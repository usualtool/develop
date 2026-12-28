<?php
namespace Controller\Ut_rag\Front;
use Model\Ut_rag\Config as ConfigModel;
use Model\Ut_rag\Kb as KbModel;
use Model\Ut_rag\Log as LogModel;
use Model\Ut_rag\Whitelist as WhitelistModel;
class Chat{
    public function __call($name,$args){
        $this->index();
    }
    private function fail(int $code,string $message,string $type="invalid_request_error"): void{
        http_response_code($code);
        header('Content-Type: application/json;charset=utf-8');
        echo json_encode(array("error"=>array("message"=>$message,"type"=>$type)),JSON_UNESCAPED_UNICODE);
    }
    private function systemPrompt(array $contexts,array $extra=array()): string{
        $ctx='';
        foreach($contexts as $i=>$row){
            $ctx.="【片段".($i+1)."】".$row["content"]."\n\n";
        }
        $prompt='你是知识库问答助手，仅依据下列知识库片段回答问题；片段中没有的信息直接回答不知道，不要编造。'
            ."\n\n".$ctx;
        if($extra){
            $prompt.="\n\n".implode("\n\n",$extra);
        }
        return $prompt;
    }
    public function index(){
        $ip=LogModel::ClientIP();
        if(!WhitelistModel::Allowed($ip)){
            $this->fail(403,"IP ".$ip." 不在访问白名单内（可在管理界面添加该 IP）","access_denied");
            return;
        }
        if(($_SERVER["REQUEST_METHOD"] ?? "")!=="POST"){
            $this->fail(405,"Method Not Allowed");
            return;
        }
        if(session_status()===PHP_SESSION_ACTIVE){
            session_write_close();
        }
        set_time_limit(0);
        ignore_user_abort(true);
        $raw=file_get_contents("php://input");
        $body=json_decode((string)$raw,true);
        if(!is_array($body)){
            $body=$_POST;
        }
        $messages=array();
        if(isset($body["messages"]) && is_array($body["messages"])){
            foreach($body["messages"] as $m){
                if(!is_array($m)) continue;
                $role=strtolower(trim((string)($m["role"] ?? "user")));
                $content=trim((string)($m["content"] ?? ""));
                if($content==="") continue;
                $messages[]=array("role"=>$role,"content"=>$content);
            }
        }
        $question=trim((string)($body["question"] ?? $body["message"] ?? ""));
        $history=array();
        if($question===""){
            for($i=count($messages)-1;$i>=0;$i--){
                if($messages[$i]["role"]==="user"){
                    $question=$messages[$i]["content"];
                    $history=array_slice($messages,0,$i);
                    break;
                }
            }
        }else{
            $history=$messages;
        }
        if($question===""){
            $this->fail(400,"messages 中缺少 user 内容");
            return;
        }
        $cfg=(new ConfigModel())->Get();
        if($cfg["api_base"]==="" || $cfg["api_key"]==="" || $cfg["chat_model"]==="" || $cfg["embed_model"]===""){
            $this->fail(400,"知识库尚未配置");
            return;
        }
        $topK=max(1,min(20,intval($body["top_k"] ?? $cfg["top_k"])));
        try{
            $rows=(new KbModel())->Lib()->search($question,$topK);
        }catch(\Throwable $e){
            $this->fail(400,"检索失败：".$e->getMessage(),"server_error");
            return;
        }
        $sources=implode(",",array_unique(array_filter(array_map(function($r){return (string)($r["source"] ?? "");},$rows))));
        $extraSystem=array();
        $turns=array();
        foreach($history as $m){
            if($m["role"]==="system") $extraSystem[]=$m["content"];
            else $turns[]=array("role"=>$m["role"],"content"=>$m["content"]);
        }
        $apiMessages=array_merge(
            array(array("role"=>"system","content"=>$this->systemPrompt($rows,$extraSystem))),
            $turns,
            array(array("role"=>"user","content"=>$question))
        );
        $temperature=isset($body["temperature"]) ? (float)$body["temperature"] : 0.2;
        $maxTokens=isset($body["max_tokens"]) ? max(1,intval($body["max_tokens"])) : 0;
        $reqPayload=array(
            "model"=>$cfg["chat_model"],
            "messages"=>$apiMessages,
            "temperature"=>$temperature
        );
        if($maxTokens>0) $reqPayload["max_tokens"]=$maxTokens;
        $model=(string)($body["model"] ?? $cfg["chat_model"]);
        $cid="chatcmpl-".bin2hex(random_bytes(6));
        $created=time();
        header("X-Know-Sources: ".rawurlencode($sources));
        $stream=!array_key_exists("stream",$body) || !in_array($body["stream"],array(false,"false",0,"0",null),true);
        $url=rtrim($cfg["api_base"],"/")."/chat/completions";
        $headers=array(
            "Content-Type: application/json",
            "Authorization: Bearer ".$cfg["api_key"],
            "Accept: ".($stream ? "text/event-stream" : "application/json")
        );
        if(!$stream){
            $reqPayload["stream"]=false;
            $ch=curl_init($url);
            curl_setopt_array($ch,array(
                CURLOPT_POST=>true,
                CURLOPT_RETURNTRANSFER=>true,
                CURLOPT_HTTPHEADER=>$headers,
                CURLOPT_POSTFIELDS=>json_encode($reqPayload,JSON_UNESCAPED_UNICODE),
                CURLOPT_TIMEOUT=>120
            ));
            $resp=curl_exec($ch);
            $err=curl_error($ch);
            curl_close($ch);
            $obj=json_decode((string)$resp,true);
            $text=trim((string)($obj["choices"][0]["message"]["content"] ?? ""));
            if($err!=="" || $text===""){
                $this->fail(500,"对话失败：".($err!=="" ? $err : (string)($obj["error"]["message"] ?? "上游未返回内容")),"server_error");
                return;
            }
            (new LogModel())->Add($question,$text,$sources,$ip);
            header('Content-Type: application/json;charset=utf-8');
            echo json_encode(array(
                "id"=>$cid,
                "object"=>"chat.completion",
                "created"=>$created,
                "model"=>$model,
                "choices"=>array(array(
                    "index"=>0,
                    "finish_reason"=>"stop",
                    "message"=>array("role"=>"assistant","content"=>$text)
                ))
            ),JSON_UNESCAPED_UNICODE);
            return;
        }
        $reqPayload["stream"]=true;
        header('Content-Type: text/event-stream;charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        while(ob_get_level()>0){@ob_end_flush();}
        $send=function($obj) use ($cid,$created,$model){
            echo "data: ".json_encode($obj,JSON_UNESCAPED_UNICODE)."\n\n";
            @flush();
        };
        $frame=function($delta,$finish) use ($send,$cid,$created,$model){
            $send(array(
                "id"=>$cid,
                "object"=>"chat.completion.chunk",
                "created"=>$created,
                "model"=>$model,
                "choices"=>array(array("index"=>0,"delta"=>(object)$delta,"finish_reason"=>$finish))
            ));
        };
        $frame(array("role"=>"assistant","content"=>""),null);
        $full="";
        $buf="";
        $collect=function($ch,string $data) use (&$full,&$buf,$frame): int{
            $buf.=$data;
            $lines=explode("\n",$buf);
            $buf=array_pop($lines);
            foreach($lines as $line){
                $line=trim($line);
                if(strpos($line,"data:")!==0) continue;
                $json=trim(substr($line,5));
                if($json==="" || $json==="[DONE]") continue;
                $obj=json_decode($json,true);
                $delta=(string)($obj["choices"][0]["delta"]["content"] ?? "");
                if($delta!==""){
                    $full.=$delta;
                    $frame(array("content"=>$delta),null);
                }
            }
            return strlen($data);
        };
        $ch=curl_init($url);
        curl_setopt_array($ch,array(
            CURLOPT_POST=>true,
            CURLOPT_RETURNTRANSFER=>false,
            CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_POSTFIELDS=>json_encode($reqPayload,JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT=>120,
            CURLOPT_WRITEFUNCTION=>$collect
        ));
        $ok=curl_exec($ch);
        $err=curl_error($ch);
        curl_close($ch);
        if($ok===false || $err!==""){
            $frame(array("content"=>"\n\n[服务异常] ".$err),null);
        }
        (new LogModel())->Add($question,$full,$sources,$ip);
        $frame(array(),"stop");
        echo "data: [DONE]\n\n";
        @flush();
    }
}
