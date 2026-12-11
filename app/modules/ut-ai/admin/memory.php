<?php
namespace Controller\Ut_ai\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Route;
use Model\Ut_ai\Memory as MemoryModel;
class Memory{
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
        $mem=new MemoryModel();
        if($do==="memory_add"){
            $ok=$mem->Add($_GET["content"]??"",$_GET["kind"]??"mistake");
            Inc::GoUrl(Route::Link("ut-ai","memory"),$ok?"记忆已保存":"保存失败，请检查内容");
        }
        if($do==="memory_toggle"){
            $ok=$mem->Toggle($_GET["id"]??0);
            Inc::GoUrl(Route::Link("ut-ai","memory"),$ok?"记忆状态已切换":"操作失败");
        }
        if($do==="memory_del"){
            $ok=$mem->Delete($_GET["id"]??0);
            Inc::GoUrl(Route::Link("ut-ai","memory"),$ok?"记忆已删除":"操作失败");
        }
        if($do==="memory_clear"){
            $mem->Clear();
            Inc::GoUrl(Route::Link("ut-ai","memory"),"记忆已清空");
        }
        $memories=$mem->Get();
        $this->app->Runin(array("title","memories"),array("记忆管理",$memories));
        $this->app->Open("memory.cms");
    }
}
