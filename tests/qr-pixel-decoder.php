<?php
declare(strict_types=1);
use BaconQrCode\Common\{FormatInformation,Version};
use BaconQrCode\Encoder\MaskUtil;
// Decode clean rendered pixels: locate finder, read format, unmask, deinterleave
// data blocks and recover the byte segment, independently of the supplied URL.
function decodePrintedPng(string $png): string {
    $image=imagecreatefromstring($png);
    if (!imageistruecolor($image)) imagepalettetotruecolor($image);
    $dark=static fn($x,$y)=>(imagecolorat($image,$x,$y)&0xffffff)<0x808080;
    $edge=0;while($edge<imagesx($image)/2 && !$dark($edge,$edge)) $edge++;
    $right=$edge;while($right<imagesx($image) && $dark($right,$edge)) $right++;
    $unit=intdiv($right-$edge,7);
    assert_true($unit>0 && $edge>=4*$unit,'Four-module quiet zone');
    $end=imagesx($image)-1;while(!$dark($end,$edge)) $end--;
    $n=intdiv($end-$edge+1,$unit);
    $pixel=static fn($x,$y)=>$dark($edge+$x*$unit+intdiv($unit,2),$edge+$y*$unit+intdiv($unit,2));
    $coords=[[0,8],[1,8],[2,8],[3,8],[4,8],[5,8],[7,8],[8,8],[8,7],[8,5],[8,4],[8,3],[8,2],[8,1],[8,0]];
    $bits=0;foreach($coords as [$x,$y]) $bits=($bits<<1)|(int)$pixel($x,$y);
    $fmt=FormatInformation::decodeFormatInformation($bits,$bits);
    assert_true($fmt!==null,'Format bits');
    $v=Version::getProvisionalVersionForDimension($n); $reserved=$v->buildFunctionPattern();
    $raw='';$up=true;
    for($col=$n-1;$col>0;$col-=2) {
        if($col===6)$col--;
        for($j=0;$j<$n;$j++){
            $y=$up?$n-1-$j:$j;
            foreach([$col,$col-1] as $x)if(!$reserved->get($x,$y))$raw.=($pixel($x,$y)!==MaskUtil::getDataMaskBit($fmt->getDataMask(),$x,$y))?'1':'0';
        }
        $up=!$up;
    }
    $lengths=[];foreach($v->getEcBlocksForLevel($fmt->getErrorCorrectionLevel())->getEcBlocks() as $group)
        for($i=0;$i<$group->getCount();$i++)$lengths[]=$group->getDataCodewords();
    $blocks=array_fill(0,count($lengths),'');$at=0;
    for($i=0;$i<max($lengths);$i++)foreach($lengths as $k=>$length)if($i<$length){$blocks[$k].=substr($raw,$at,8);$at+=8;}
    $data=implode('',$blocks);$pos=0;$take=static function(int $size)use($data,&$pos):int{$val=bindec(substr($data,$pos,$size));$pos+=$size;return $val;};
    $mode=$take(4);if($mode===7){$take(8);$mode=$take(4);}
    assert_true($mode===4,'Byte mode');
    $length=$take($v->getVersionNumber()<10?8:16);$result='';
    for($i=0;$i<$length;$i++)$result.=chr($take(8));return $result;
}
