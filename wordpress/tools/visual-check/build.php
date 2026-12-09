<?php
define('ABSPATH','/tmp/harness/wp/');
define('FLS_DIR','/home/user/fig-leaf-concepts/wordpress/figleaf-site/');
class WP_Error { public $m; function __construct($c,$m){$this->m=$m;} function get_error_message(){return $this->m;} }
function is_wp_error($x){return $x instanceof WP_Error;}
function sanitize_file_name($s){return $s;} function sanitize_text_field($s){return $s;} function sanitize_title($s){return strtolower(preg_replace('/[^a-z0-9]+/i','-',$s));}
function sanitize_key($s){return strtolower(preg_replace('/[^a-z0-9_\-]/i','',$s));}
function esc_html($s){return htmlspecialchars($s);} function esc_url($s){return $s;} function esc_url_raw($s){return $s;} function wp_kses_post($s){return $s;} function esc_attr($s){return $s;}
function home_url($p=''){return 'https://staging.test'.$p;}
function get_stylesheet_directory_uri(){return "https://staging.test/wp-content/themes/figleaf-bb-child";}
function get_post($id=0){return (object)["ID"=>$id,"post_excerpt"=>"","post_content"=>""];}
function sanitize_html_class($c){return preg_replace("/[^A-Za-z0-9_-]/","",$c);}
function wp_parse_url($u,$c){return parse_url($u,$c);}
$P=[]; $META=[]; $OPT=[]; $TERMS=[]; $TMETA=[]; $NEXT=1000;
function wp_insert_post($a,$e=false){ global $P,$NEXT; $id=$NEXT++; $a['ID']=$id; $P[$id]=$a; return $id; }
function wp_update_post($a,$e=false){ global $P; $P[$a['ID']]=array_merge($P[$a['ID']],$a); return $a['ID']; }
function wp_delete_post($id,$f=false){ global $P,$META; if(!isset($P[$id]))return false; unset($P[$id],$META[$id]); return true; }
function wp_delete_attachment($id,$f=false){ return wp_delete_post($id,$f); }
function get_post_type($id){ global $P; return $P[$id]['post_type']??false; }
function update_post_meta($id,$k,$v){ global $META; $META[$id][$k]=$v; }
function get_post_meta($id,$k,$s=false){ global $META; return $META[$id][$k]??''; }
function get_posts($q){ global $P,$META; $out=[]; $types=(array)$q['post_type'];
  foreach($P as $id=>$p){ if(!in_array('any',$types)&&!in_array($p['post_type'],$types)) continue;
    if(in_array('any',$types)&&in_array($p['post_type'],['attachment','fl-theme-layout','fl-builder-template','nav_menu_item'])) continue;
    if(($q['post_status']??'any')==='publish'&&($p['post_status']??'publish')!=='publish') continue;
    if(isset($q['meta_key'])&&!isset($META[$id][$q['meta_key']])) continue;
    if(isset($q['meta_value'])&&$META[$id][$q['meta_key']]!==$q['meta_value']) continue; $out[]=$id; }
  if($q['posts_per_page']>0) $out=array_slice($out,0,$q['posts_per_page']); return $out; }
function get_post_status($id){ global $P; return $P[$id]['post_status']??'publish'; } function get_the_title($id){ global $P; return $P[$id]['post_title']??''; }
function get_permalink($id){return "https://staging.test/?p=$id";}
function get_option($k,$d=false){ global $OPT; return $OPT[$k]??$d; } function update_option($k,$v,$a=null){ global $OPT; $OPT[$k]=$v; } function delete_option($k){ global $OPT; unset($OPT[$k]); }
function maybe_serialize($d){return (is_array($d)||is_object($d))?serialize($d):$d;}
function get_current_user_id(){return 1;} function post_type_exists($t){return true;} function taxonomy_exists($t){return true;} function get_stylesheet(){return 'figleaf-bb-child';}
function wp_set_object_terms($id,$s,$t){ global $META; $META[$id]['__terms'][$t]=$s; }
function wp_tempnam($n){return tempnam('/tmp',$n);} function download_url($u,$t=0){ return new WP_Error('x','blocked in harness'); }
function media_handle_sideload($f,$p,$t=null){ global $P,$NEXT; if(!is_readable($f['tmp_name'])) return new WP_Error('x','no file'); $id=$NEXT++; $P[$id]=['post_type'=>'attachment','name'=>$f['name']]; unlink($f['tmp_name']); return $id; }
function wp_get_attachment_url($id){ global $P; return "https://staging.test/wp-content/uploads/".$P[$id]['name']; }
function wp_delete_file($f){ @unlink($f); }
// menus
function wp_get_nav_menus(){ global $TERMS; return array_values(array_map(fn($t)=>(object)$t,$TERMS)); }
function wp_create_nav_menu($n){ global $TERMS,$NEXT; $id=$NEXT++; $TERMS[$id]=['term_id'=>$id,'name'=>$n,'slug'=>sanitize_title($n)]; return $id; }
function wp_get_nav_menu_object($slug){ global $TERMS; foreach($TERMS as $t) if($t['slug']===$slug||$t['term_id']===$slug) return (object)$t; return false; }
function get_term($id){ global $TERMS; return (object)$TERMS[$id]; }
function wp_delete_nav_menu($id){ global $TERMS,$P; unset($TERMS[$id]); foreach($P as $k=>$p) if(($p['menu']??0)===$id) unset($P[$k]); return true; }
function get_term_meta($id,$k,$s=false){ global $TMETA; return $TMETA[$id][$k]??''; } function update_term_meta($id,$k,$v){ global $TMETA; $TMETA[$id][$k]=$v; }
function wp_update_nav_menu_item($m,$i,$a){ global $P,$NEXT; $id=$NEXT++; $P[$id]=['post_type'=>'nav_menu_item','menu'=>$m,'title'=>$a['menu-item-title'],'url'=>$a['menu-item-url'],'menu_item_parent'=>$a['menu-item-parent-id'],'menu_order'=>$id,'ID'=>$id]; return $id; }
function wp_get_nav_menu_items($m){ global $P; $o=[]; foreach($P as $p) if(($p['menu']??0)===$m) $o[]=(object)$p; return $o; }
class FLBuilderModel {
  public static $modules = ['heading'=>1,'rich-text'=>1,'button'=>1,'photo'=>1,'numbers'=>1,'menu'=>1,'figleaf-hero-rotator'=>1,'figleaf-office-status'=>1];
  static $g=['row_width'=>'1100','module_margins'=>'20'];
  static function get_global_settings(){ return (object)self::$g; } static function save_global_settings($s){ self::$g=array_merge(self::$g,$s); }
  static function get_row_defaults(){ return (object)['width'=>'fixed','content_width'=>'fixed','padding_top'=>'','padding_bottom'=>'','class'=>'']; }
  static function get_col_defaults(){ return (object)['size'=>100,'class'=>'']; }
  static function get_module_defaults($t){ return null; }
  static function update_layout_data($d,$s,$id){ update_post_meta($id, $s==='published'?'_fl_builder_data':'_fl_builder_draft', $d); }
  static function delete_asset_cache_for_all_posts(){}
  static function generate_node_id(){ return substr(md5(uniqid('',true)),0,13); }
}
require FLS_DIR.'includes/class-fls-layout.php';
require FLS_DIR.'includes/class-fls-build.php';
function show($t,$r){ echo "== $t\n  ",implode("\n  ",$r['log']),"\n  warnings: ",json_encode($r['warnings']),"\n"; }
$jh=wp_insert_post(['post_type'=>'fl-theme-layout','post_title'=>'JavaKick Header','post_status'=>'publish']); update_post_meta($jh,'_fl_theme_layout_type','header'); update_post_meta($jh,'_fl_theme_builder_locations',['general:site']);
$jf=wp_insert_post(['post_type'=>'fl-theme-layout','post_title'=>'JavaKick Footer','post_status'=>'publish']); update_post_meta($jf,'_fl_theme_layout_type','footer'); update_post_meta($jf,'_fl_theme_builder_locations',['general:site']);
echo "requirements: ",json_encode(FLS_Build::requirements()),"\n";
show('dry run',(new FLS_Build(false,true))->run());
show('first run',(new FLS_Build())->run());
echo "front page: ",$OPT['page_on_front']," show_on_front=",$OPT['show_on_front']," row_width=",FLBuilderModel::$g['row_width']," site_icon=",$OPT['site_icon'],"\n";
$counts=array_count_values(array_column($P,'post_type')); echo json_encode($counts)," menus=",count($TERMS),"\n";
echo "conflicts: ",json_encode(FLS_Build::themer_conflicts()),"\n"; echo FLS_Build::park_conflicts(),"\n"; echo "after park: ",count(FLS_Build::themer_conflicts())," statuses ",get_post_status($jh),get_post_status($jf)," req=",json_encode(FLS_Build::requirements()),"\n";
echo "status where: ",json_encode(array_column(FLS_Build::status(),'where')),"\n";
show('second run (nothing edited)',(new FLS_Build())->run());
$counts2=array_count_values(array_column($P,'post_type')); echo "after rerun ",json_encode($counts2),"\n";
// simulate an editor change on the homepage and a menu
$home=$OPT['page_on_front']; $d=$META[$home]['_fl_builder_data']; $first=reset($d); $first->settings->padding_top='99'; $META[$home]['_fl_builder_data']=$d;
$mid=array_key_first($TERMS); wp_update_nav_menu_item($mid,0,['menu-item-title'=>'Extra','menu-item-url'=>'/x','menu-item-parent-id'=>0]);
echo "status: ",json_encode(array_map(fn($s)=>$s['edited'],FLS_Build::status())),"\n";
show('third run (home + one menu edited)',(new FLS_Build())->run(['menus','home']));
echo "home padding kept: ",reset($META[$home]['_fl_builder_data'])->settings->padding_top,"\n";
show('forced',(new FLS_Build(true))->run(['home']));
echo "home padding after force: ",reset($META[$home]['_fl_builder_data'])->settings->padding_top,"\n";
// an unrelated page must survive removal
$other=wp_insert_post(['post_type'=>'page','post_title'=>'fig leaf home (Eric)']);
echo FLS_Build::remove_all(),"\n";
echo "left: ",json_encode(array_column($P,'post_title')), " menus=",count($TERMS)," front=",$OPT['page_on_front'],"\n";
