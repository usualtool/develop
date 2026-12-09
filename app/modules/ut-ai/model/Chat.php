<?php
namespace Model\Ut_ai;
use usualtool\Lib\Data;
class Chat{
    public function GetList($lb,$limit="0,20"){
        return Data::QueryData("cms_ai_chat","","lb=?","id desc",$limit,array(intval($lb)));
    }
    public function GetOne($id,$lb){
        $res=Data::QueryData("cms_ai_chat","","id=? and lb=?","","0,1",array(intval($id),intval($lb)));
        $list=is_array($res["querydata"]??null)?$res["querydata"]:array();
        return count($list)>0?$list[0]:array();
    }
    /**
     * 对话维度分组列表：同 code 归为一组（一组一次会话），无 code 的旧记录按单条一组
     * 返回 array("list"=>分组元数据,"total"=>分组总数)
     * 元数据字段：key、code、id（组内最新一条id）、preview（首问预览）、rounds（轮数）、qtime（首问时间）、atime（最近时间）、uid
     */
    public function GetGroups($lb,$offset=0,$listnum=20){
        $res=Data::QueryData("cms_ai_chat","","lb=?","id desc","0,500",array(intval($lb)));
        $rows=is_array($res["querydata"]??null)?$res["querydata"]:array();
        $groups=array();
        foreach($rows as $row){
            $code=trim((string)($row["code"]??""));
            $key=$code!==""?"c:".$code:"r:".intval($row["id"]);
            if(!isset($groups[$key])){
                $groups[$key]=array(
                    "key"=>$key,
                    "code"=>$code,
                    "id"=>intval($row["id"]),
                    "preview"=>(string)($row["question"]??""),
                    "rounds"=>1,
                    "qtime"=>(string)($row["qtime"]??""),
                    "atime"=>(string)($row["atime"]??""),
                    "uid"=>intval($row["uid"]??0)
                );
                continue;
            }
            // 倒序遍历，后遇到的为更早轮次：首问与开始时间持续回退
            $groups[$key]["rounds"]++;
            $groups[$key]["preview"]=(string)($row["question"]??$groups[$key]["preview"]);
            $groups[$key]["qtime"]=(string)($row["qtime"]??$groups[$key]["qtime"]);
            if((string)($row["atime"]??"")>$groups[$key]["atime"]){
                $groups[$key]["atime"]=(string)($row["atime"]??"");
            }
        }
        $list=array_values($groups);
        return array("list"=>array_slice($list,$offset,$listnum),"total"=>count($list));
    }
    /**
     * 取一段对话的全部轮次（按时间正序），$key 传分组 key（c:code 或 r:单条id）
     */
    public function GetRounds($lb,$key){
        $key=trim((string)$key);
        if($key===""){
            return array();
        }
        if(strpos($key,"r:")===0){
            $row=$this->GetOne(intval(substr($key,2)),$lb);
            return empty($row)?array():array($row);
        }
        $code=strpos($key,"c:")===0?substr($key,2):$key;
        if($code===""){
            return array();
        }
        $res=Data::QueryData("cms_ai_chat","","lb=? and code=?","id asc","",array(intval($lb),$code));
        return is_array($res["querydata"]??null)?$res["querydata"]:array();
    }
}
