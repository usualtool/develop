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
        $model=new ChatModel();
        $key=preg_replace('/[^A-Za-z0-9_:-]/','',substr((string)($_GET["key"]??""),0,60));
        if($key!==""){
            // 对话详情：一段对话的全部轮次
            $rounds=$model->GetRounds($lb,$key);
            foreach($rounds as &$row){
                // 提问纯文本换行；回答保留原始换行，交给前端 ut_md 渲染 markdown；trim 去掉首尾换行避免开头多余 <br>
                $row["question_html"]=nl2br(preg_replace("/\n{2,}/","\n",str_replace(array("\r\n","\r"),"\n",htmlspecialchars(trim((string)($row["question"]??"")),ENT_QUOTES,"UTF-8"))));
                $row["answer_html"]=preg_replace("/\n{2,}/","\n",str_replace(array("\r\n","\r"),"\n",htmlspecialchars(trim((string)($row["answer"]??"")),ENT_QUOTES,"UTF-8")));
            }
            unset($row);
            $app->Runin(array("title","lb","key","rounds","roundnum","backurl"),
                array("对话详情",$lb,$key,$rounds,count($rounds),Route::Link("ut-ai","chat","lb=".$lb)));
            $app->Open("chat_rounds.cms");
            return;
        }
        // 对话维度分组列表
        $curpage=intval($_GET["page"] ?? 1);
        if($curpage<1){$curpage=1;}
        $listnum=20;
        $offset=($curpage-1)*$listnum;
        $res=$model->GetGroups($lb,$offset,$listnum);
        $groups=is_array($res["list"])?$res["list"]:array();
        $total=ceil(intval($res["total"])/$listnum);
        foreach($groups as &$g){
            $g["preview_html"]=htmlspecialchars(mb_substr((string)$g["preview"],0,40,"UTF-8"),ENT_QUOTES,"UTF-8");
            $g["detail_url"]=Route::Link("ut-ai","chat","key=".(string)$g["key"]."&lb=".$lb);
        }
        unset($g);
        $app->Runin(array("title","groups","lb","total","curpage","listnum","pagelink"),
            array($lb===2?"工作日志 - 普通会话":"工作日志 - 超管会话",$groups,$lb,$total,$curpage,$listnum,"?"));
        $app->Open("chat.cms");
    }
}
