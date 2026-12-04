<?php
namespace Controller\Ut_ai\Admin;
use usualtool\Lib\Route;
use Model\Ut_ai\Chat as ChatModel;
class Chat{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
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
}