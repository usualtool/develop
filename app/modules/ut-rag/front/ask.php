<?php
namespace Controller\Ut_rag\Front;
use Model\Ut_rag\Config as ConfigModel;
use Model\Ut_rag\Kb as KbModel;
use Model\Ut_rag\Log as LogModel;
class Ask{
    public function __call($name,$args){
        $this->index();
    }
    private function sameOrigin(): bool{
        $host=strtolower(trim((string)($_SERVER["HTTP_HOST"] ?? "")));
        $src=trim((string)($_SERVER["HTTP_ORIGIN"] ?? ""));
        if($src==="") $src=trim((string)($_SERVER["HTTP_REFERER"] ?? ""));
        if($src==="" || $host==="") return false;
        $u=parse_url($src);
        if(!is_array($u)) return false;
        $netloc=strtolower((string)($u["host"] ?? ""));
        if(isset($u["port"])) $netloc.=":".$u["port"];
        if(($at=strrpos($netloc,"@"))!==false) $netloc=substr($netloc,$at+1);
        return $netloc===$host;
    }
    public function index(){
        if(!$this->sameOrigin()){
            http_response_code(403);
            header('Content-Type: application/json;charset=utf-8');
            echo json_encode(array("error"=>"请求来源校验失败"),JSON_UNESCAPED_UNICODE);
            return;
        }
        if(session_status()===PHP_SESSION_ACTIVE){
            session_write_close();
        }
        set_time_limit(0);
        ignore_user_abort(true);
        header('Content-Type: text/event-stream;charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        while(ob_get_level()>0){@ob_end_flush();}
        $send=function($event,$text="",$extra=array()){
            echo "data: ".json_encode(array_merge(array("event"=>$event,"text"=>(string)$text),$extra),JSON_UNESCAPED_UNICODE)."\n\n";
            @flush();
        };
        if($_SERVER["REQUEST_METHOD"]!=="POST"){
            $send("error","Method Error");
            $send("end");
            return;
        }
        $question=trim((string)($_POST["message"] ?? ""));
        if($question==="" && ($_SERVER["CONTENT_TYPE"] ?? "")!==""){
            $body=json_decode((string)file_get_contents("php://input"),true);
            if(is_array($body)){
                $question=trim((string)($body["question"] ?? $body["message"] ?? ""));
            }
        }
        $ip=LogModel::ClientIP();
        if($question===""){
            $send("error","消息不能为空");
            $send("end");
            return;
        }
        $kb=new KbModel();
        if(!$kb->Chunkable()){
            $send("error","知识库尚未配置");
            $send("end");
            return;
        }
        try{
            $rows=$kb->Lib()->search($question,(new ConfigModel())->Get()["top_k"]);
        }catch(\Throwable $e){
            $send("error","检索失败：".$e->getMessage());
            $send("end");
            return;
        }
        $sources=array();
        foreach($rows as $row){
            $sources[]=$row["source"];
        }
        $sources=implode(",",array_unique(array_filter($sources)));
        try{
            $answer=$kb->Chat()->stream($question,$rows,function($delta) use ($send){
                $send("delta",$delta);
            });
        }catch(\Throwable $e){
            $send("error","对话失败：".$e->getMessage());
            $send("end");
            return;
        }
        (new LogModel())->Add($question,$answer,$sources,$ip);
        $send("sources",$sources);
        $send("done","",array("ip"=>$ip));
        $send("end");
    }
}