<?php
namespace Controller\Ut_rag\Admin;
use usualtool\Lib\Data;
class Log{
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
        if($do==="del"){
            Data::DelData("cms_rag_log","id=?",array(intval($_GET["id"] ?? 0)));
        }
        $page=empty($_GET["page"]) ? 1 : intval($_GET["page"]);
        $pagenum=15;
        $minid=$pagenum*($page-1);
        $data=Data::QueryData("cms_rag_log","*","","id desc","{$minid},{$pagenum}");
        $total=(int)($data["querynum"] ?? 0);
        $totalpage=ceil($total/$pagenum);
        $this->app->Runin(array("title","logs"),array("问答记录",$data["querydata"] ?? array()));
        $this->app->Runin(array("total","curpage","listnum","pagelink"),array($totalpage,$page,$pagenum,""));
        $this->app->Open("log.cms");
    }
}