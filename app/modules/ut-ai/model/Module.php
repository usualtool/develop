<?php
namespace Model\Ut_ai;
class Module{
    public function ListModules(){
        return \usualtool\Lib\Ai::ListModules();
    }
    public function FindModule($keyword){
        return \usualtool\Lib\Ai::FindModule($keyword);
    }
    public function Describe($mid){
        return \usualtool\Lib\Ai::DescribeModule($mid);
    }
    public function AllowTable($mid,$table){
        return \usualtool\Lib\Ai::AllowTable($mid,$table);
    }
}