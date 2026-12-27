<?php

if (!defined ('ABSPATH'))  exit;

?>

<script type='text/javascript'>
jQuery(document).ready(function($) {
  $("#reset").submit(function() {
    return confirm("You are about to delete all your menus.\n 'Cancel' to stop, 'OK' to delete.");
  });
});
</script>

<?php

include_once ('wpm-tree.php');

function wpm_help ($menu)
{
?>
<h2>To display this menu:</h2>

<p><strong>A) If you are using a block theme</strong>, use a <em>shortcode block</em> containing the <em>menubar</em> shortcode:</p>

<p><code>[menubar menu='<?php echo esc_html($menu->name); ?>']</code>.</p>

<p><strong>B) If you are using a classic theme with a page builder</strong>, use a text block containing the <em>menubar</em> shortcode:</p>

<p><code>[menubar menu='<?php echo esc_html($menu->name); ?>']</code>.</p>

<p><strong>C) If you are using a classic theme without a page builder</strong>, you have three choices:</p>

<p><strong>c1)</strong> Insert the following line of code where you wish to display your menu:</p>

<p><code>&lt?php do_action('menubar','<?php echo esc_html($menu->name); ?>'); ?></code></p>

<p>A good starting place to insert the above line of code could be at the end of the <em>header.php</em> file of your theme. Note that instead of editing your theme you should create a child theme where you can apply your changes.</p>

<p><strong>c2)</strong> Use the <em>Menubar</em> widget to place your menu in a widget area of your theme.</p>

<p><strong>c3)</strong> Use the <em>menubar</em> shortcode in a post or page, or in a shortcode area of your theme:</p>

<p><code>[menubar menu='<?php echo esc_html($menu->name); ?>']</code></p>
<?php
}

function wpm_get_default_menu ()
{
	$menus = wpm_get_menus ();
	return isset ($menus[0]->id)? $menus[0]->id: 0;
}

function wpm_list_menu_items ($menuid)
{
	global $wpdb, $wpm_options, $wpm_error;

	$menu = wpm_read_node ($menuid);
?>

<?php
	global $wpm_current;
	$wpm_current = $menu;
?>

<div class="wrap">

<h2><?php printf(__('Menu Items of: %s', 'menubar'), esc_html($menu->name)); ?></h2>

<table class="widefat">

	<thead>
	<tr>
      <th colspan="2" style="text-align: center;"><?php _e('Order', 'menubar') ?></th>
	  <th scope="col"><?php _e('Name', 'menubar') ?></th>
	  <th scope="col"><?php _e('Type', 'menubar') ?></th>
      <th scope="col"><?php _e('Fields', 'menubar') ?></th>
      <th colspan="2" style="text-align: center;"><?php _e('Action', 'menubar') ?></th>
	</tr>
	</thead>
	
	<tbody id="the-list">
	
<?php if ($menu->down)  wpm_print_tree ($menu->id, $menu->down, 0, 0, ''); ?>
	
	</tbody>
</table>

<?php if ($wpm_error == 'ghostchildren')
	_e('<strong style="color:red;">* Children items of CategoryTree, PageTree and TagList types are ignored</strong>', 'menubar');
?>

</div>

<?php		
}

function wpm_print_tree ($menuid, $item_id, $prev_id, $level, $class)
{
	global $wpm_options, $wpm_error;

	$item = wpm_read_node ($item_id);
	$next_id = $item->side;

	$menu = wpm_read_node ($menuid);
	
	$class = ($class == "") ? "alternate" : "";

	$url = $wpm_options->menubar_url;

	$url_up		= $wpm_options->form_action . 
		'&amp;action=swap&amp;menuid=' . $menuid . '&amp;itemid=' . $prev_id;

	$url_down 	= $wpm_options->form_action . 
		'&amp;action=swap&amp;menuid=' . $menuid . '&amp;itemid=' . $item->id;

	$url_edit	= $wpm_options->form_action . 
		'&amp;action=edit&amp;menuid=' . $menuid . '&amp;itemid=' . $item->id;
 
	$url_delete	= $wpm_options->form_action . 
		'&amp;action=delete&amp;menuid=' . $menuid . '&amp;itemid=' . $item->id; 

	$up   = $prev_id? "<a href='" . wp_nonce_url ($url_up, 'swap_' . $prev_id) . "' class='edit' title='".__('move up','menubar')."'>
				<img src='$url/up.gif' /></a>": "";
				
	$down = $next_id? "<a href='" . wp_nonce_url ($url_down, 'swap_' . $item->id) . "' class='edit' title='".__('move down','menubar')."'>
				<img src='$url/down.gif' /></a>": "";

	$image = (!empty ($menu->features['images']) && !empty ($item->imageurl))? 
				"<img src=\"$item->imageurl\" height=\"16\" width=\"16\" />": '';
	
	$edit = "<a href='$url_edit' class='edit'>" . __('Edit', 'menubar') . "</a>";
	
	$delete = "<a href='" . wp_nonce_url ($url_delete, 'delete_' . $item->id) . 
		"' class='delete'>" . __('Delete', 'menubar') . "</a>";

	$name = wpm_display_name ($item);
	if ($item->down && in_array ($item->type, array ('CategoryTree', 'PageTree', 'TagList')))
	{
		$name = "<strong style=\"color:red;\">$name *</strong>";
		$wpm_error = 'ghostchildren';
	}

	echo "<tr class=\"$class\">
		<td align='center'>$up</td>
		<td align='center'>$down</td>
		<td>" . str_repeat("&#8212; ", $level) . "$image $name</td>
		<td>$item->type</td>
		<td>";

	$sel = wpm_display_selection ($item);
	if (isset ($sel[1]))  echo "<strong>{$sel[0]}</strong> {$sel[1]} ";

	echo wpm_display_fields ($item);
	
	echo "</td>
		<td align='center'>$edit</td>
		<td align='center'>$delete</td>
		</tr>\n";
		
	if ($item->down)  $class = wpm_print_tree ($menuid, $item->down, 0, $level+1, $class);
	if ($item->side)  $class = wpm_print_tree ($menuid, $item->side, $item_id, $level, $class);
		
	return $class;
}

function wpm_menu_dropdown ($menuid)
{
	$menus = wpm_get_menus ();

	$out = "<select name='menuid' style='width: 10em;' >\n";

	foreach ($menus as $menu) :
		$selected = ($menu->id == $menuid)? 'selected' : ''; 
		$out .= "<option value='$menu->id' $selected> ". esc_html($menu->name). " </option>\n";
	endforeach;

	$out .= "</select>\n";
	echo $out;

	return true;
}

function wpm_template_dropdown ($active_template, $echo=true)
{
	global $wpm_options;

	$templates = array();
	$root = $wpm_options->templates_dir;

	$folders = @ dir ($root);
	if ($folders)
	{
		while (($folder = $folders->read()) !== false)
		{
			if (substr ($folder, 0, 1) == '.')  continue;
			if (is_dir ("$root/$folder"))
			{
				$found = 0;
				$cfiles = array();

				$files = @ dir ("$root/$folder");
				if ($files)
				{
					while (($file = $files->read()) !== false)
					{
						if (substr ($file, 0, 1) == '.')  continue;
						elseif ($file == $wpm_options->php_file)  $found = 1;
						elseif (substr ($file, -4) == '.css')  $cfiles[] = $file;
					}
				}
				
				if ($found) 
				{
					$templates[] = wpm_2to1 ($folder, '');
					foreach ($cfiles as $cfile)
						$templates[] = wpm_2to1 ($folder, $cfile);
				}
			}
		}
	}

	if (count ($templates) == 0)  return false;

	sort ($templates);

	$out = "<select name='template' >\n";

	foreach ($templates as $template) :
		$selected = ($template == $active_template)? 'selected' : ''; 
		$out .= "<option value='" . $template . "' $selected> $template </option>\n";
	endforeach;

	$out .= "</select>\n";
	if ($echo)  echo $out;

	return true;
}

function wpm_template_exists ($template)
{
	global $wpm_options;

	$root = $wpm_options->templates_dir;
	list ($folder, $file) = wpm_1to2 ($template);

	return file_exists ("$root/$folder/$file");
}

function wpm_2to1 ($folder, $cfile)
{
	if ($cfile)  return "$folder " . __('with','menubar') . " $cfile";
	return "$folder " . __('without','menubar') . " CSS";
}

function wpm_1to2 ($template)
{
	$list = array();
	
	$pieces = explode (" ", $template);
	$list[0] = $pieces[0];
	$list[1] = array_pop ($pieces);
	if ($list[1] == 'CSS') $list[1] = '';

	return $list;
}

function wpm_check_templates ()
{
	global $wpm_options;

	$root = $wpm_options->templates_dir;
	
	if (!file_exists ("$root"))  return 1;
	
	$tpfound = wpm_template_dropdown ('', false);
	if (!$tpfound)  return 2;

	return 0;
}

function wpm_get_fields ()
{
	$exclude = array ('_wp_http_referer', '_wpnonce');
	
	$fields = new stdClass;
	foreach ($_POST as $key => $value)
	{
		if (in_array ($key, $exclude))  continue;
		$fields->$key = stripslashes_deep ($value);
	}

	switch ($fields->type)
	{
	case 'Home':
	case 'FrontPage':
	case 'Heading':
		$fields->selection = '';
		break;
	case 'TagList':
		$fields->selection = '';
		if (empty ($fields->exclude))  $fields->exclude = array();
		break;
	case 'PageTree':
	case 'CategoryTree':
		if (empty ($fields->exclude))  $fields->exclude = array();
		if (empty ($fields->headings))  $fields->headings = array();
		break;
	}
	
	return $fields;
}

$msg      = 0;
$submit   = isset ($_REQUEST['submit'])?   trim (stripslashes ($_REQUEST['submit'])): '';
$action   = isset ($_REQUEST['action'])?   trim (stripslashes ($_REQUEST['action'])): '';
$itemid   = isset ($_REQUEST['itemid'])?   (int)$_REQUEST['itemid']: 0;
$order    = isset ($_REQUEST['order'])?    (int)$_REQUEST['order']: 0;
$orderid  = isset ($_REQUEST['orderid'])?  (int)$_REQUEST['orderid']: 0;
$menuid   = isset ($_REQUEST['menuid'])?   (int)$_REQUEST['menuid']: 0;
$menuname = isset ($_REQUEST['menuname'])? trim (stripslashes ($_REQUEST['menuname'])): '';
$template = isset ($_REQUEST['template'])? trim (stripslashes ($_REQUEST['template'])): '';

switch ($submit)
{
case __('Reset Menubar', 'menubar'):

	check_admin_referer ('reset');

	wpm_drop_tree ();
	wpm_create_tree ();
	$msg = 6; 

break;
case __('Select Menu', 'menubar'):

break;
case __('Delete Menu', 'menubar'):

	if (wpm_read_node ($menuid) === null)  break;
	check_admin_referer ('deletemenu');

	if (wpm_delete_node ($menuid))
	{
		$menuid = wpm_get_default_menu ();
		$msg = 7; 
	}
	else
		$msg = 8; 

break;
case __('Edit Menu', 'menubar'):

	if (wpm_read_node ($menuid) === null)  break;

	$action = 'editmenu';
	$wpm_menu = wpm_read_node ($menuid);
	include ('wpm-edit-menu.php');
	include ('admin-footer.php');
	exit;

break;
case __('Update Menu', 'menubar'):

	if (wpm_read_node ($menuid) === null)  break;
	if (!wpm_template_exists ($template))  break;
	check_admin_referer ('updatemenu_' . $menuid);

	$wpm_menu = new stdClass;
	$wpm_menu->name = $menuname;
	$list = wpm_1to2 ($template);
	$wpm_menu->selection = $list[0];
	$wpm_menu->cssclass = $list[1];

	wpm_include ($wpm_menu->selection, '');
	$features = 'wpm_features_' . $wpm_menu->selection;
	$wpm_menu->features = isset ($GLOBALS[$features])? $GLOBALS[$features]: array();
	
	if (wpm_update_node ($menuid, $wpm_menu))
		$msg = 9; 
	else
		$msg = 10; 

break;
case __('Add New Menu', 'menubar'):  

	$wpm_menu = null;
	include ('wpm-edit-menu.php');
	include ('admin-footer.php');
	exit;

break;
case __('Add Menu', 'menubar'):  

	if (!wpm_template_exists ($template))  break;
	check_admin_referer ('addmenu');

	$wpm_menu = new stdClass;
	$wpm_menu->name = $menuname;
	$wpm_menu->type = $wpm_options->menu_type;
	$list = wpm_1to2 ($template);
	$wpm_menu->selection = $list[0];
	$wpm_menu->cssclass = $list[1];

	wpm_include ($wpm_menu->selection, '');
	$features = 'wpm_features_' . $wpm_menu->selection;
	$wpm_menu->features = isset ($GLOBALS[$features])? $GLOBALS[$features]: array();
	
	$wpm_menu = wpm_create_child (0, $wpm_menu);
	
	if ($menuid = $wpm_menu->id)
		$msg = 11; 
	else
		$msg = 12; 

break;
}

switch ($action)
{
case 'swap':

	if (wpm_read_node ($itemid) === null)  break;
	check_admin_referer ('swap_' . $itemid);

	wpm_swap_node ($itemid);

break;
case 'add':

	if (wpm_read_node ($menuid) === null)  break;
	check_admin_referer ('add');

	$wpm_item = wpm_get_fields ();
	if ($wpm_item->selection == null)
	{
		if ($wpm_item->type == 'Page')		$wpm_item->type = 'PageTree';
		if ($wpm_item->type == 'Category')	$wpm_item->type = 'CategoryTree';
		if ($wpm_item->type == 'Tag')		break;
	}

	if (empty ($order))
		$created = wpm_create_child ($menuid, $wpm_item);
	else switch ($order)
	{
	case '1':  $created = wpm_create_before ($orderid, $wpm_item); break;
	case '2':  $created = wpm_create_child ($orderid, $wpm_item); break;
	case '3':  $created = wpm_create_after ($orderid, $wpm_item); break;
	default:   $created = 0; break;
	}

	if ($created)
		$msg = 1; 
	else
		$msg = 4; 

break;
case 'delete':

	if (wpm_read_node ($itemid) === null)  break;
	check_admin_referer ('delete_' . $itemid);

	if (wpm_delete_node ($itemid))
		$msg = 2; 
	else
		$msg = 14;
		
break;
case 'edit':
	
	if (wpm_read_node ($menuid) === null)  break;
	if (wpm_read_node ($itemid) === null)  break;

	$item = wpm_read_node ($itemid);
	include_once ('wpm-edit.php');
	wpm_item_form ('edit', $menuid, $item);
	include ('admin-footer.php');
	exit;

break;
case 'update':

	if (wpm_read_node ($itemid) === null)  break;
	check_admin_referer ('update_' . $itemid);

	$wpm_item = wpm_get_fields ();
	if ($wpm_item->selection == null)
	{
		if ($wpm_item->type == 'Page')		$wpm_item->type = 'PageTree';
		if ($wpm_item->type == 'Category')	$wpm_item->type = 'CategoryTree';
		if ($wpm_item->type == 'Tag')		break;
	}

	switch ($order)
	{
	case '1':  wpm_move_before ($orderid, $itemid); break;
	case '2':  wpm_move_child ($orderid, $itemid); break;
	case '3':  wpm_move_after ($orderid, $itemid); break;
	}

	$updated = wpm_update_node ($itemid, $wpm_item);
	
	if ($updated)
		$msg = 3; 
	else
		$msg = 5; 

break;
}

$messages[1] = __('Menu item added.', 'menubar');
$messages[2] = __('Menu item deleted.', 'menubar');
$messages[3] = __('Menu item updated.', 'menubar');
$messages[4] = __('Menu item not added.', 'menubar');
$messages[5] = __('Menu item not updated.', 'menubar');
$messages[6] = __('Menubar cleared.', 'menubar');
$messages[7] = __('Menu deleted.', 'menubar');
$messages[8] = __('Error: menu is not empty!', 'menubar');
$messages[9] = __('Menu updated.', 'menubar');
$messages[10] = __('Menu not updated.', 'menubar');
$messages[11] = __('Menu added.', 'menubar');
$messages[12] = __('Error: duplicate or null menu name!', 'menubar');
$messages[13] = __('Please add your first menu.', 'menubar');
$messages[14] = __('Error: item has sub-items!', 'menubar');
$messages[15] = __('Menubar templates folder <em>wp-content/plugins/'. MENUBAR_TEMPLATES. '</em> not found.', 'menubar');
$messages[16] = __('No Menubar templates found in <em>wp-content/plugins/'. MENUBAR_TEMPLATES. '</em>.', 'menubar');

$mclass = array ( '',
	'notice-success', 'notice-success', 'notice-success', 'notice-error',
	'notice-error',   'notice-success', 'notice-success', 'notice-error',
	'notice-success', 'notice-error',   'notice-success', 'notice-error',
	'notice-info',    'notice-error',   'notice-error',   'notice-error',
	);

if (!$menuid)  $menuid = wpm_get_default_menu ();
if (!$menuid)  $msg = 13;

$missingtp = wpm_check_templates (); 
if ($missingtp)  $msg = $missingtp + 14;

?>

<div class="wrap">
<h2><?php echo "Menubar $wpm_options->wpm_version"; ?></h2>
<br />

<?php if ($msg) : ?>
<div id="message" class="notice <?php echo $mclass[$msg]; ?> inline"><p><?php echo $messages[$msg]; ?></p></div>
<?php endif; ?>

<?php if (!$missingtp) { ?>

<form name="viewmenu" id="viewmenu" method="post" action="<?php echo $wpm_options->form_action; ?>">
	<fieldset>
	
	<?php if ($menuid) {
		wp_nonce_field ('deletemenu');
		wpm_menu_dropdown ($menuid); ?>
		<input type="submit" name="submit" value="<?php _e('Select Menu', 'menubar'); ?>" class="button" />
		<input type="submit" name="submit" value="<?php _e('Edit Menu', 'menubar'); ?>" class="button" />
		<input type="submit" name="submit" value="<?php _e('Delete Menu', 'menubar'); ?>" class="button delete" />
	<?php } ?>
	
	<input type="submit" name="submit" value="<?php _e('Add New Menu', 'menubar'); ?>" class="button" />
	</fieldset>
</form>

<?php } ?>

</div>

<?php

	if (!$missingtp)
	if ($menuid)
	{
		wpm_list_menu_items ($menuid); 

		include_once ('wpm-edit.php');
		wpm_item_form ('create', $menuid);
	}

	$heading = __('Reset Menubar', 'menubar');
	$form = '<form name="reset" id="reset" method="post" action="'. $wpm_options->form_action. '">';

?>

<div class="wrap">
<?php if (isset ($wpm_current))  wpm_help ($wpm_current); ?>
</div>

<hr />
<div class="wrap">
<h2><?php echo $heading; ?></h2>

<?php echo $form; wp_nonce_field ('reset'); ?>
<p class="submit">
<input type="submit" name="submit" value="<?php _e('Reset Menubar', 'menubar'); ?>"  />
<strong>
<?php _e('Clean up the Menubar data', 'menubar'); ?>
</strong>
</p>
</form>

</div>
