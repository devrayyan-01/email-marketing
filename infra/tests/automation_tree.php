<?php
require dirname(__DIR__,2).'/app/Automation/Tree.php';
use App\Automation\Tree;
$step=['type'=>'send','campaign_id'=>7];
$branch=['type'=>'if','condition'=>'replied','yes'=>[['type'=>'stop']],'no'=>[$step]];
$flow=Tree::parse(json_encode([$branch,['type'=>'approval']]),[7]);
if (Tree::parse(json_encode([['type'=>'wait','minutes'=>90,'working_days'=>true],['type'=>'assign','user_id'=>3]]),[])===[]) exit(3);
if (Tree::advance($flow,true)!==[['type'=>'stop'],['type'=>'approval']] ||
    Tree::advance($flow,false)!==[$step,['type'=>'approval']]) exit(1);
foreach ([[],[['type'=>'unknown']],[$step+['from'=>'x']], [['type'=>'send','campaign_id'=>8]],
    [['type'=>'wait','minutes'=>-1]], [['type'=>'until','at'=>'2027-02-31T10:00']],
    [['type'=>'add_tag','tag_id'=>'Newsletter']],[['type'=>'wait','minutes'=>3,'working_days'=>'yes']],
    [['type'=>'assign','user_id'=>0]],array_fill(0,101,$step)] as $bad) {
    try { Tree::parse(json_encode($bad),[7]); exit(2); } catch (InvalidArgumentException) {}
}
echo "PASS nested branch continuation, invalid nodes, protected tags and campaign scope\n";
