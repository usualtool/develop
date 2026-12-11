<?php
namespace Model\Ut_ai;
use usualtool\Lib\Data;
use usualtool\Lib\Ai as UAiLib;
/**
 * AI 长期记忆管理（cms_ai_memory）
 */
class Memory{
    public function Get(){
        if(!Data::ModTable("cms_ai_memory")){
            return array();
        }
        $rows=Data::QueryData("cms_ai_memory","id,kind,content,source,hits,state,addtime,lasttime","","state desc,hits desc,id desc","200");
        return is_array($rows)?($rows["querydata"]??array()):array();
    }
    public function Add($content,$kind="mistake"){
        $content=trim((string)$content);
        if($content===""){
            return false;
        }
        $kind=in_array((string)$kind,array("mistake","lesson","preference"),true)?(string)$kind:"mistake";
        return UAiLib::MemorySave(array(array("kind"=>$kind,"content"=>mb_substr($content,0,200))),"admin");
    }
    public function Toggle($id){
        $id=(int)$id;
        if($id<=0 || !Data::ModTable("cms_ai_memory")){
            return false;
        }
        return Data::RunYu("update cms_ai_memory set state=1-state,lasttime=? where id=?",array(date("Y-m-d H:i:s"),$id));
    }
    public function Delete($id){
        $id=(int)$id;
        if($id<=0 || !Data::ModTable("cms_ai_memory")){
            return false;
        }
        return Data::RunYu("delete from cms_ai_memory where id=?",array($id));
    }
    public function Clear(){
        if(!Data::ModTable("cms_ai_memory")){
            return true;
        }
        return Data::RunYu("delete from cms_ai_memory");
    }
}
