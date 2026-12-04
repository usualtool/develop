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
}