<?php
define('ABSPATH','/tmp/harness/wp/');
$D='/home/user/fig-leaf-concepts/wordpress/figleaf-build/';
function home_url($p=''){return 'https://staging.example.test'.$p;}
function get_stylesheet_directory_uri(){return "https://staging.example.test/wp-content/themes/figleaf-bb-child";}
function esc_html($s){return htmlspecialchars($s);} function esc_url($s){return $s;} function wp_kses_post($s){return $s;}
function esc_attr($s){return htmlspecialchars($s);} function wp_strip_all_tags($s){return strip_tags($s);}
class FLBuilderModel {
  public static $modules = ['heading'=>1,'rich-text'=>1,'button'=>1,'photo'=>1,'numbers'=>1,'menu'=>1,'figleaf-hero-rotator'=>1,'figleaf-office-status'=>1];
  static function get_row_defaults(){ return (object)['width'=>'fixed','content_width'=>'fixed','bg_type'=>'none','padding_top'=>'','padding_bottom'=>'','class'=>'','id'=>'']; }
  static function get_col_defaults(){ return (object)['size'=>100,'class'=>'']; }
  static function get_module_defaults($t){
    $d=['heading'=>['heading'=>'','tag'=>'h2','link'=>''],'rich-text'=>['text'=>'','class'=>''],'button'=>['text'=>'','link'=>'','link_target'=>'_self','class'=>''],
        'photo'=>['photo'=>'','photo_source'=>'library','link_type'=>'','link_url'=>'','class'=>''],'numbers'=>['layout'=>'default','number_type'=>'percent','number'=>'','number_suffix'=>'','after_number_text'=>''],
        'menu'=>['menu'=>'','menu_layout'=>'horizontal','submenu_hover_toggle'=>'fade','submenu_click_toggle'=>'arrows','collapse'=>'1','mobile_title'=>'','mobile_toggle'=>'hamburger','mobile_breakpoint'=>'mobile','menu_align'=>'left'],
        'figleaf-office-status'=>['show_bell'=>'yes'],
        'figleaf-hero-rotator'=>['lead'=>'','prefix'=>'','subhead'=>'','items'=>[],'cta_text'=>'','cta_link'=>'','call_text'=>'','call_link'=>'','animate'=>'yes','seconds'=>'3.6','resume_after'=>'2.5']];
    return isset($d[$t])?(object)$d[$t]:null; }
  static function generate_node_id(){ static $n=0; return sprintf('n%012d',++$n); }
}
require $D.'includes/class-flb-layout.php';
$images=[]; $i=100; foreach(json_decode(file_get_contents($D.'build/specs/images.json'),true) as $k=>$v){ $images[$k]=['id'=>$i,'url'=>"https://staging.example.test/u/$i.jpg"]; $i++; }
$menus=[]; foreach(json_decode(file_get_contents($D.'build/specs/menus.json'),true) as $k=>$v){ $menus[$k]=$k.'-slug'; }
$total=0;
foreach(['header','footer','home'] as $s){
  $spec=json_decode(file_get_contents($D."build/specs/$s.json"),true);
  $L=new FLB_Layout($images,$menus); $d=$L->build($spec['rows']);
  $types=[]; $bad=0;
  foreach($d as $id=>$n){ $types[$n->type]=($types[$n->type]??0)+1; if($n->parent!==null && !isset($d[$n->parent])) $bad++; if($id!==$n->node)$bad++;
    if($n->type==='module'){ array_walk_recursive_obj($n->settings, function($v) use (&$bad,$s){ if(is_string($v)&&strpos($v,'{{')!==false){ echo "UNRESOLVED in $s: $v\n"; $bad++; } }); } }
  echo "$s: ",json_encode($types)," bad=$bad warnings=",json_encode($L->warnings ?? null)," errors=",json_encode($L->errors ?? null),"\n";
}
function array_walk_recursive_obj($o,$f){ foreach((array)$o as $v){ if(is_array($v)||is_object($v)) array_walk_recursive_obj($v,$f); else $f($v);} }
