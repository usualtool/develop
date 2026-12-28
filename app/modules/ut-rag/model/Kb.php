<?php
namespace Model\Ut_rag;
use usualtool\Rag\Rag as RagLib;
use usualtool\Rag\Chat as ChatLib;
class Kb{
    private array $config;
    public function __construct(){
        $this->config=(new Config())->Get();
    }
    public function Lib(): RagLib{
        $cfg=$this->config;
        $dir=dirname($cfg["db_file"]);
        if(!is_dir($dir)){
            @mkdir($dir,0755,true);
        }
        return new RagLib(array(
            "db_path"=>$cfg["db_file"],
            "dim"=>$cfg["dim"],
            "api_base"=>$cfg["api_base"],
            "api_key"=>$cfg["api_key"],
            "embed_model"=>$cfg["embed_model"]
        ));
    }
    public function Chat(): ChatLib{
        $cfg=$this->config;
        return new ChatLib($cfg["api_base"],$cfg["api_key"],$cfg["chat_model"]);
    }
    public function Ready(): bool{
        $cfg=$this->config;
        return $cfg["api_base"]!=="" && $cfg["api_key"]!=="" && $cfg["embed_model"]!=="";
    }
    public function Chunkable(): bool{
        $cfg=$this->config;
        return $cfg["api_base"]!=="" && $cfg["api_key"]!=="" && $cfg["chat_model"]!=="";
    }
    public function Sources(): array{
        return $this->Lib()->sources();
    }
    public function Ingest(string $path,string $source=""): int{
        $cfg=$this->config;
        return $this->Lib()->ingestFile($path,$cfg["chunk_size"],$cfg["overlap"]);
    }
    public function DeleteSource(string $source): int{
        return $this->Lib()->deleteSource($source);
    }
}
