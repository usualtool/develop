<?php
namespace Controller\Ut_ai\Admin;
use Model\Ut_ai\Chat as ChatModel;
class Chat_log{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        global $app;
        $id=intval($_GET["id"]??0);
        $lb=intval($_GET["lb"]??1);
        if($lb!==2){$lb=1;}
        $row=$id>0?(new ChatModel())->GetOne($id,$lb):array();
        if(empty($row)){
            $app->Runin(array("title","row","lb","question_html","answer_html","qtime","atime"),
                array("对话详情 - 未找到",array(),$lb,"","","",""));
            $app->Open("chat_log.cms");
            return;
        }
        $app->Runin(array("title","row","lb","question_html","answer_html","qtime","atime"),
            array("对话详情 #".$row["id"],$row,$lb,
                htmlspecialchars((string)($row["question"]??""),ENT_QUOTES,"UTF-8"),
                htmlspecialchars((string)($row["answer"]??""),ENT_QUOTES,"UTF-8"),
                (string)($row["qtime"]??""),
                (string)($row["atime"]??"")));
        $app->Open("chat_log.cms");
    }
}