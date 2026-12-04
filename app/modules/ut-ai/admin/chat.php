<?php
namespace Controller\Ut_ai\Admin;
use usualtool\Lib\Ai as UAiLib;
use usualtool\Lib\Route;
use Model\Ut_ai\Config;
use Model\Ut_ai\Chat as ChatModel;
class Chat{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        if($_SERVER["REQUEST_METHOD"]!=="POST"){
            $this->log();
            return;
        }
        $this->sse();
    }
    private function log(){
        global $app;
        $lb=intval($_GET["lb"] ?? 1);
        if($lb!==2){$lb=1;}
        $curpage=intval($_GET["page"] ?? 1);
        if($curpage<1){$curpage=1;}
        $listnum=20;
        $offset=($curpage-1)*$listnum;
        $res=(new ChatModel())->GetList($lb,$offset.",".$listnum);
        $list=is_array($res["querydata"]??null)?$res["querydata"]:array();
        $total=ceil(intval($res["querynum"]??0)/$listnum);
        foreach($list as &$row){
            $row["question_html"]=htmlspecialchars((string)($row["question"]??""),ENT_QUOTES,"UTF-8");
            $row["detail_url"]=Route::Link("ut-ai","chat_log","id=".intval($row["id"])."&lb=".$lb);
        }
        unset($row);
        $app->Runin(array("title","chats","lb","total","curpage","listnum","pagelink"),
            array($lb===2?"对话日志 - 普通会话":"对话日志 - 超管会话",$list,$lb,$total,$curpage,$listnum,"?"));
        $app->Open("chat.cms");
    }
    private function sse(){
        if(session_status()===PHP_SESSION_ACTIVE){
            session_write_close();
        }
        header('Content-Type: text/event-stream;charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        while(ob_get_level()>0){@ob_end_flush();}
        $send=function($event,$text=""){
            echo "data: ".json_encode(array("event"=>$event,"text"=>(string)$text),JSON_UNESCAPED_UNICODE)."\n\n";
            @flush();
        };
        if($_SERVER["REQUEST_METHOD"]!=="POST"){
            $send("error","Method Error");
            $send("end");
            return;
        }
        $message=trim((string)($_POST["message"]??""));
        if($message===""){
            $send("error","消息不能为空");
            $send("end");
            return;
        }
        if(mb_strlen($message)>4000){
            $message=mb_substr($message,0,4000);
        }
        $config=new Config();
        $cfg=$config->Get();
        $model=(string)($cfg["index_model"]??"");
        if($model==="" && !empty($cfg["allowed_models"])){
            $model=$cfg["allowed_models"][0];
        }
        if($model===""){
            $send("error","未配置AI模型，请先在「AI 应用-配置」中设置");
            $send("end");
            return;
        }
        $messages=array();
        $systemPrompt=(string)($cfg["system_prompt"]??"");
        if($systemPrompt!==""){
            $messages[]=array("role"=>"system","content"=>$systemPrompt);
        }
        $history=$_POST["history"]??array();
        if(is_string($history)){
            $decoded=json_decode($history,true);
            $history=is_array($decoded)?$decoded:array();
        }
        if(is_array($history)){
            $kept=0;
            foreach($history as $h){
                if($kept>=10){break;}
                $role=(string)($h["role"]??"");
                $content=trim((string)($h["content"]??""));
                if(!in_array($role,array("user","assistant")) || $content===""){
                    continue;
                }
                if(mb_strlen($content)>2000){
                    $content=mb_substr($content,0,2000);
                }
                $messages[]=array("role"=>$role,"content"=>$content);
                $kept++;
            }
        }
        $messages[]=array("role"=>"user","content"=>$message);
        $reply=UAiLib::ToolStream($messages,$model,function($event,$payload)use($send){
            if($event==="content"||$event==="error"||$event==="busy"||$event==="thinking"){
                $send($event,$payload);
            }
        },5);
        $send("reply",$reply);
        $send("end");
    }
}