<?php
namespace Controller\Ut_ai\Admin;
use usualtool\Lib\Data;
use usualtool\Lib\Route;
use Model\Ut_ai\Chat as ChatModel;
class Agent{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        global $app;
        $model=new ChatModel();
        $res=$model->GetGroups(1,0,10);
        $logs=is_array($res["list"])?$res["list"]:array();
        foreach($logs as &$g){
            $g["preview_html"]=htmlspecialchars(mb_substr((string)$g["preview"],0,30,"UTF-8"),ENT_QUOTES,"UTF-8");
            $g["detail_url"]=Route::Link("ut-ai","agent","key=".(string)$g["key"]);
        }
        unset($g);
        $key=preg_replace('/[^A-Za-z0-9_:-]/','',substr((string)($_GET["key"]??""),0,60));
        $dopen=false;
        $dview=false;
        $dcode="";
        $hist_json="";
        $rounds=array();
        if($key!==""){
            $rounds=$model->GetRounds(1,$key);
            foreach($rounds as &$row){
                // 提问纯文本换行；回答保留原始换行，交给前端 ut_md 渲染 markdown；trim 去掉首尾换行避免开头多余 <br>
                $row["question_html"]=nl2br(preg_replace("/\n{2,}/","\n",str_replace(array("\r\n","\r"),"\n",htmlspecialchars(trim((string)($row["question"]??"")),ENT_QUOTES,"UTF-8"))));
                $row["answer_html"]=preg_replace("/\n{2,}/","\n",str_replace(array("\r\n","\r"),"\n",htmlspecialchars(trim((string)($row["answer"]??"")),ENT_QUOTES,"UTF-8")));
            }
            unset($row);
            if(!empty($rounds)){
                $dview=true;
                if(strpos($key,"c:")===0){
                    $dopen=true;
                    $dcode=substr($key,2);
                }else{
                    // 无 code 的零散记录：进入时回填一个 code，转为可续聊会话
                    $newcode=substr(md5(uniqid("",true)),0,20);
                    if(Data::UpdateData("cms_ai_chat",array("code"=>"?"),"id=?",array($newcode,$rounds[0]["id"]))){
                        $dopen=true;
                        $dcode=$newcode;
                        $key="c:".$newcode;
                    }
                }
                if($dopen){
                    // 注入原 code 与历史上下文
                    $hist=array();
                    foreach(array_slice($rounds,-10) as $row){
                        $hist[]=array("role"=>"user","content"=>mb_substr((string)($row["question"]??""),0,2000,"UTF-8"));
                        $hist[]=array("role"=>"assistant","content"=>mb_substr((string)($row["answer"]??""),0,2000,"UTF-8"));
                    }
                    $hist_json=htmlspecialchars(json_encode($hist,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES,"UTF-8");
                }
            }
        }
        $app->Runin(array("title","logs","dopen","dview","dkey","dcode","hist","rounds","roundnum"),
            array("Agent工作台",$logs,$dopen,$dview,$key,$dcode,$hist_json,$rounds,count($rounds)));
        $app->Open("agent.cms");
    }
}
