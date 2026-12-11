<?php
namespace Controller\Ut_ai\Admin;
use usualtool\Lib\Ai as UAiLib;
use usualtool\Lib\Data;
use Model\Ut_ai\Config;
class Talk{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        if(session_status()===PHP_SESSION_ACTIVE){
            session_write_close();
        }
        // 工具链路（写文章/生图/视频）耗时可能远超默认 30 秒，取消执行时限
        set_time_limit(0);
        // 客户端中断后继续完成工具执行与日志落库
        ignore_user_abort(true);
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
        $chatcode=preg_replace('/[^A-Za-z0-9_-]/','',substr((string)($_POST["code"]??""),0,50));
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
        $qtime=date("Y-m-d H:i:s");
        $reply=UAiLib::ToolStream($messages,$model,function($event,$payload)use($send){
            if($event==="content"||$event==="error"||$event==="busy"||$event==="thinking"){
                $send($event,$payload);
            }
        },10);
        // 用户纠错兜底沉淀：AI 已通过 record_feedback 主动记录时自动跳过，避免重复
        UAiLib::FeedbackCapture($messages);
        if(trim($reply)!==""){
            $uid=isset($_SESSION["admin_id"])?intval($_SESSION["admin_id"]):0;
            Data::ModTable("cms_ai_chat") && Data::InsertData("cms_ai_chat",array(
                "lb"=>"?","code"=>"?","uid"=>"?","question"=>"?","answer"=>"?","qtime"=>"?","atime"=>"?"
            ),array(1,$chatcode,$uid,$message,$reply,$qtime,date("Y-m-d H:i:s")));
        }
        $send("reply",$reply);
        $send("end");
    }
}