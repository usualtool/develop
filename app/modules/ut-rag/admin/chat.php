<?php
namespace Controller\Ut_rag\Admin;
use Model\Ut_rag\Kb as KbModel;
use Model\Ut_rag\Log as LogModel;
class Chat{
    private $app;
    public function __construct(){
        global $app;
        $this->app=$app;
    }
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        $do=$_GET["do"] ?? "";
        if($do==="stream"){
            $this->stream();
        }
        $kb=new KbModel();
        $this->app->Runin("title","对话测试");
        $this->app->Runin("ready",$kb->Chunkable());
        $this->app->Open("chat.cms");
    }
    private function stream(){
        if(session_status()===PHP_SESSION_ACTIVE){
            session_write_close();
        }
        set_time_limit(0);
        ignore_user_abort(true);
        header('Content-Type: text/event-stream;charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        while(ob_get_level()>0){@ob_end_flush();}
        $send=function($event,$text=""){
            echo "data: ".json_encode(array("event"=>$event,"text"=>(string)$text),JSON_UNESCAPED_UNICODE)."\n\n";
            @flush();
        };
        $question=trim((string)($_POST["message"] ?? ""));
        if($question===""){
            $send("error","消息不能为空");
            $send("end");
            return;
        }
        $kb=new KbModel();
        if(!$kb->Chunkable()){
            $send("error","请先完成知识库配置（对话模型未设置）");
            $send("end");
            return;
        }
        try{
            $rows=$kb->Lib()->search($question,(new \Model\Ut_rag\Config())->Get()["top_k"]);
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
        (new LogModel())->Add($question,$answer,$sources);
        $send("sources",$sources);
        $send("end");
    }
}