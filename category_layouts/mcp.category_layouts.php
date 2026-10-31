<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Category Layouts Module Control Panel File
 *
 * @category	Module
 * @author		Simon Andersohn
 * @link		https://github.com/ignetic
 */

require_once PATH_THIRD.'category_layouts/config.php';

class Category_layouts_mcp {
	
	public $version = CATEGORY_LAYOUTS_VERSION;
	private $module_name = CATEGORY_LAYOUTS_CLASS_NAME;

	private $settings = array();
	private $site_id = 1;
	private $_form_url;
	private $_base_url;

	private $default_settings = array(
		'site_id' => 1,
		'group_id' => 0,
		'layout' => '',
		'settings' => ''
	);
	
	/**
	 * Constructor
	 */
	public function __construct()
	{
		$this->module_name = strtolower(str_replace(array('_ext', '_mcp', '_upd'), "", __CLASS__));
		
		if(!defined('URL_THIRD_THEMES')) {
			define('URL_THIRD_THEMES',	ee()->config->slash_item('theme_folder_url').'third_party/');
		}
		
		$this->site_id = ee()->config->item('site_id');

		$this->_form_url = ee('CP/URL', 'addons/settings/'.$this->module_name); 
		$this->_base_url = ee('CP/URL', 'addons/settings/'.$this->module_name); 

	}

	/**
	 * Index Function
	 *
	 * @return 	void
	 */
	public function index()
	{
		if ( ! $this->hasPermission('can_edit_categories'))
		{
			show_error(lang('unauthorized_access'), 403);
		}

		$group_id = ee()->input->get('group_id');
		if ( ! ctype_digit((string) $group_id))
		{
			$group_id = FALSE;
		}
		
		$vars['base_url'] = $this->_base_url;
		$vars['form_url'] = $this->_form_url.AMP.'method=save_settings'.AMP.'group_id='.$group_id;
		
		$vars['cat_managment_url'] = ee('CP/URL', 'categories');
	
		
		// Menus js
		$js_vars = array();
		$js_menus = 'menus_ee4.js';

		$js_vars['group_id'] = $group_id; 
		$js_vars['layouts_url'] = $this->_base_url; 
		$js = ee()->load->view($js_menus, $js_vars, TRUE);
		
		// Default page
		if ( ! $group_id)
		{
			ee()->cp->add_to_foot('<script type="text/javascript">'.$js.'</script>');
			$this->generateSidebar();
			return ee()->load->view('index', $vars, TRUE);
		}
		
		
		// Category page
		$this->get_gettings($group_id);
		
		$vars['group_name'] = lang('category_group_not_found');

		// Get cat group name
		$q = ee()->db->select('group_name')
				->where('group_id', $group_id)
				->get('category_groups');
		$results = $q->result_array();
		foreach ($results as $result) {
			$vars['group_name'] = $result['group_name'];
		}
				
		$included_items = array();
		$included = array();
		$excluded = array();
		$num_cols = 2;


		// Get Editors List
		$wygwamInstalled = ee()->addons_model->module_installed('wygwam');
		$rteInstalled = ee()->addons_model->module_installed('rte');
		$editor_select = array('textarea' => 'Textarea');

		if ($rteInstalled && ee()->db->table_exists('rte_toolsets'))
		{
			$rte_configs = ee('Model')->get('rte:Toolset')->all()->toArray();
		
			
			foreach ($rte_configs as $row)
			{
				$editor_select['Rich Text Editor']['rte:'.$row['toolset_id']] = 'RTE: '.(isset($row['toolset_name']) ? $row['toolset_name'] : $row['name']);
			}
		}
		if ($wygwamInstalled && ee()->db->table_exists('wygwam_configs'))
		{
			$wygwam_configs = ee()->db->select('config_id, config_name')
				->get('wygwam_configs');
			
			foreach ($wygwam_configs->result_array() as $row)
			{
				$editor_select['Wygwam']['wygwam:'.$row['config_id']] = 'Wygwam: '.$row['config_name'];
			}
		}


		$cat_fields = array();

		$q = ee()->db->select('field_id, field_name, field_label, field_type')
				->where('group_id', $group_id)
				->order_by('field_order')
				->get('category_fields');

		$results = $q->result_array();

		foreach ($results as $result) {
			$cat_fields[$result['field_id']] = $result;
			if ($cat_fields[$result['field_id']]['field_type'] == 'textarea')
			{
				$cat_fields[$result['field_id']]['editor_select'] = $editor_select;
			}
		}

		// Sort layouts into selected/included items
		if (is_array($this->settings['layout']))
		{
			foreach ($this->settings['layout'] as $irow => $row)
			{
				foreach ($row as $icol => $col)
				{
					if (empty($col)) 
					{
						$included[$irow][$icol] = array();
					}
					else
					{
						foreach ($col as $field_id => $field)
						{
							if (isset($cat_fields[$field->id]))
							{
								if (isset($field->element))
								{
									$cat_fields[$field->id]['element'] = $field->element;
								}
								$included_items[$field->id] = $cat_fields[$field->id];
								$included[$irow][$icol][$field->id] = $cat_fields[$field->id];
							}
							else
							{

								$included[$irow][$icol] = array();
							}	
						}
					}
				}
			}
		}


		// Vars
		$cat_group_link = 'categories/group/';

		
		$vars['cat_group_link'] = ee('CP/URL')->make($cat_group_link . $group_id);
		$vars['editor_select'] = $editor_select;
		$vars['cat_editor'] = (isset($this->settings['settings']['cat_editor']) ? $this->settings['settings']['cat_editor'] : '');
		$vars['image_max_width'] = (isset($this->settings['settings']['image_max_width']) ? $this->settings['settings']['image_max_width'] : '');
		$vars['layout_style'] = (isset($this->settings['settings']['layout_style']) ? $this->settings['settings']['layout_style'] : '');
		
		$vars['included'] = $included;
		$vars['excluded'] = array_diff_key($cat_fields, $included_items);
		
		$vars['num_cols'] = $num_cols;
		$vars['group_id'] = $group_id;
		$vars['layout'] = $this->settings['layout'];

		$css_vars = array();
		$css = ee()->load->view('settings.css', $css_vars, TRUE);
		ee()->cp->add_to_head('<style>'.$css.'</style>');

		$js .= ee()->load->view('settings.js', $js_vars, TRUE);
		
		ee()->cp->add_to_foot('<script src="https://cdnjs.cloudflare.com/ajax/libs/jqueryui-touch-punch/0.2.3/jquery.ui.touch-punch.min.js"></script>');
		ee()->cp->add_to_foot('<script type="text/javascript">'.$js.'</script>');
		
		
		ee()->cp->add_js_script(array('ui' => array( 'core', 'widget', 'mouse', 'sortable')));
		
		$this->generateSidebar($group_id);

		return ee()->load->view('settings', $vars, TRUE);
		 
	}
	
	/**
	 * Remove Function
	 *
	 * @return 	void
	 */
	public function remove()
	{
		if ( ! $this->hasPermission('can_edit_categories'))
		{
			show_error(lang('unauthorized_access'), 403);
		}

		$group_id = ee()->input->post('content_id');
		
		if (ctype_digit((string) $group_id))
		{
			ee()->db->delete($this->module_name, array('group_id' => $group_id, 'site_id' => $this->site_id));
		}
		
		ee()->functions->redirect($this->_base_url.AMP.'group_id='.$group_id);
	}
	
	/**
	 * Remove Function
	 *
	 * @param 	group_id int
	 * @return 	settings array
	 */
	function get_gettings($group_id=FALSE)
	{
		if ( ! ee()->db->table_exists($this->module_name))
		{
			ee('CP/Alert')->makeBanner($this->module_name)
				->asIssue()
				->withTitle(lang('fail_get_settings'))
				->addToBody(lang('fail_get_settings_desc'))
				->defer();
				
			ee()->functions->redirect($this->_base_url);

			return FALSE;
		}
		
		if ($group_id)
		{
			ee()->db->where('group_id', $group_id);
		}
		ee()->db->where('site_id', $this->site_id);
		$result = ee()->db->get($this->module_name);
		
		$module_settings = array();
		
		if ($result->num_rows() > 0)
		{
			$module_settings['site_id'] = $result->row('site_id');
			$module_settings['group_id'] = $result->row('group_id');
			$module_settings['layout'] = json_decode($result->row('layout'));
			$module_settings['settings'] = unserialize($result->row('settings'), array('allowed_classes' => FALSE));
		}

		$this->settings = array_merge($this->default_settings, $module_settings);

		return $this->settings;
	}
	
		
	/**
	 * Save Settings
	 *
	 * This function provides a little extra processing and validation
	 * than the generic settings form.
	 *
	 * @return void
	 */
    function save_settings($data=array(), $redirect=TRUE)
    {
		if ( ! $this->hasPermission('can_edit_categories'))
		{
			show_error(lang('unauthorized_access'), 403);
		}

		if (!empty($data))
		{
			$settings = $data;
		}
		elseif (!empty($_POST))
		{
			unset($_POST['submit']);
			$settings = $_POST;
		}
		else
		{
			show_error(lang('unauthorized_access'));
			return;
		}

		$group_id = ee()->input->post('group_id');
		$layout = ee()->input->post('layout');
		$settings = ee()->input->post('settings');

		if ( ! ctype_digit((string) $group_id))
		{
			show_error(lang('unauthorized_access'));
		}

		// The layout is stored as JSON and read back into the editor's script
		if ($layout !== '' && json_decode($layout) === NULL)
		{
			$layout = '';
		}

		$cat_groups = ee()->db
			->where('group_id', $group_id)
			->where('site_id', $this->site_id)
			->get('category_groups');

		if ($cat_groups->num_rows() == 0)
		{
			ee('CP/Alert')->makeStandard($this->module_name)
				->asWarning()
				->withTitle(lang('fail_layout_updated'))
				->addToBody(lang('fail_layout_updated_desc'))
				->defer();
				
			if ($redirect)
			{
				ee()->functions->redirect($this->_base_url);
			}
		}

		$data = array(
			'site_id'			=> $this->site_id,
			'group_id'			=> $group_id,
			'layout'			=> $layout,
			'settings'			=> serialize($settings)
		);

		$results = ee()->db
			->where('group_id', $group_id)
			->where('site_id', $this->site_id)
			->get($this->module_name);

		if ($results->num_rows() > 0)
		{
			ee()->db->update($this->module_name, $data, array('group_id' => $group_id, 'site_id' => $this->site_id));
		}
		else
		{
			ee()->db->insert($this->module_name, $data);
		}

		ee('CP/Alert')->makeStandard($this->module_name)
			->asSuccess()
			->withTitle(lang('success_layout_updated'))
			->addToBody(lang('success_layout_updated_desc'))
			->defer();

		if ($redirect)
		{
			ee()->functions->redirect($this->_base_url.AMP.'group_id='.$group_id);
		}
		
    }

    public function category_field_list($group_id = null)
    {
        if (!ctype_digit((string) $group_id) || !$this->hasPermission('can_edit_categories')) {
            exit;
        }

        $fields = ee('Model')->get('CategoryField')
            ->with('CategoryGroup')
            ->filter('CategoryGroup.group_id', $group_id)
            ->filter('field_type', 'IN', ['text', 'select'])
            ->order('field_order')
            ->all();

        $output = '<select id="category_field_select">';
        $output .= '<option value=""> -- quick edit fields -- </option>';
        $output .= '<option value="cat_image">Category image</option>';
        foreach ($fields as $field) {
            if (strpos($field->field_label, '[cat_list]') !== false) {
                continue;
            }
            $attrs = '';
            if ($field->field_type === 'select') {
                $settings = $field->field_settings;
                $pairs = isset($settings['value_label_pairs']) ? $settings['value_label_pairs'] : [];
                $attrs = ' data-options="' . htmlspecialchars(json_encode((object) $pairs), ENT_QUOTES) . '"';
            }
            $output .= '<option value="' . (int) $field->field_id . '"' . $attrs . '>' . htmlspecialchars($field->field_label, ENT_QUOTES) . '</option>';
        }
        $output .= '</select>';

        echo $output;
        exit;
    }

    public function category_field_data($group_id = null, $field_id = null)
    {
        if (!ctype_digit((string) $group_id) || !ctype_digit((string) $field_id) || !$this->hasPermission('can_edit_categories')) {
            exit;
        }

        $field_name = 'field_id_' . $field_id;

        $categories = ee('Model')->get('Category')
            ->with('CategoryGroup')
            ->filter('CategoryGroup.group_id', $group_id)
            ->fields($field_name)
            ->all()->toArray();

        $output = [];

        foreach ($categories as $cat) {
            if (isset($cat[$field_name])) {
                $output[$cat['cat_id']] = $cat[$field_name];
            }
        }

        echo json_encode($output);
        exit;
    }

    public function save_category_field_data()
    {
        $cat_id = ee()->input->post('cat_id');
        $field_id = ee()->input->post('field_id');
        $content = ee()->input->post('content');

        if (!ctype_digit((string) $cat_id) || !ctype_digit((string) $field_id) || !$this->hasPermission('can_edit_categories')) {
            $this->respond(false);
        }

        $field_name = 'field_id_' . $field_id;

        $category = ee('Model')->get('Category', $cat_id)->first();
        $field = ee('Model')->get('CategoryField', $field_id)->first();

        // Only a text or select field of this category's own group
        if (!$category || !$field || $field->group_id != $category->group_id || !in_array($field->field_type, ['text', 'select'])) {
            $this->respond(false);
        }

        $category->$field_name = $content;
        $category->save();
        $this->respond(true);
    }

    /**
     * What the category list needs to open EE's file picker: asked for only when "Category image"
     * is chosen, so it runs as a normal CP request with everything loaded
     */
    public function file_picker()
    {
        if (!$this->hasPermission('can_edit_categories')) {
            exit;
        }

        $dir = 'all';
        $destinations = ee('Model')->get('UploadDestination')
            ->filter('site_id', ee()->config->item('site_id'))
            ->filter('module_id', 0)
            ->all();
        foreach ($destinations as $destination) {
            if (strcasecmp(trim($destination->name), 'Category Images') === 0) {
                $dir = $destination->id;
            }
        }

        // The picker's search and upload controls use EE's drag and drop field, normally loaded
        // with the page. Its settings and language strings go to the browser with its scripts.
        ee()->load->library('file_field');
        ee()->lang->loadfile('fieldtypes');
        ee()->file_field->loadDragAndDropAssets();
        $globals = ee()->javascript->global_vars;

        $base = URL_THEMES_GLOBAL_ASSET . 'javascript/' . PATH_JS . '/';

        echo json_encode([
            'globals' => [
                'lang' => isset($globals['lang']) ? $globals['lang'] : [],
                'dragAndDrop' => isset($globals['dragAndDrop']) ? $globals['dragAndDrop'] : [],
                'fileManager' => ['fileDirectory' => ['createUrl' => ee('CP/URL')->make('files/uploads/create')->compile()]],
            ],
            'scripts' => [
                $base . 'fields/file/file_field_drag_and_drop.js',
                $base . 'fields/file/concurrency_queue.js',
                $base . 'fields/file/file_upload_progress_table.js',
                $base . 'fields/file/drag_and_drop_upload.js',
                $base . 'cp/files/picker.js',
            ],
            'url' => ee('CP/URL')->make('addons/settings/filepicker/modal', [
                'requested_directory' => $dir,
                'field_upload_locations' => $dir,
                'type' => 'all',
                'hasFilters' => 1,
                'hasUpload' => 1,
            ])->compile(),
            'modal' => ee('View')->make('ee:_shared/modal')->render(['name' => 'modal-file', 'contents' => '']),
        ]);
        exit;
    }

    /**
     * Each category's image in a group: its stored value and a thumbnail, keyed by cat_id
     */
    public function category_image_data($group_id = null)
    {
        if (!ctype_digit((string) $group_id) || !$this->hasPermission('can_edit_categories')) {
            exit;
        }

        $categories = ee('Model')->get('Category')
            ->filter('group_id', $group_id)
            ->fields('cat_id', 'cat_image')
            ->all();

        $ids = [];
        foreach ($categories as $category) {
            if ($id = $this->fileIdOf($category->cat_image)) {
                $ids[] = $id;
            }
        }

        $thumbs = [];
        if ($ids) {
            foreach (ee('Model')->get('File', array_unique($ids))->all() as $file) {
                $thumbs[$file->file_id] = $file->getAbsoluteThumbnailURL();
            }
        }

        ee()->load->library('file_field');

        $output = [];
        foreach ($categories as $category) {
            $value = (string) $category->cat_image;
            $id = $this->fileIdOf($value);
            $output[$category->cat_id] = [
                'set' => $value !== '' && $value !== '0',
                'thumb' => $id && isset($thumbs[$id]) ? $thumbs[$id] : ($value ? ee()->file_field->parse_string($value) : ''),
            ];
        }

        echo json_encode($output);
        exit;
    }

    /**
     * Sets a category's image to a file (file_id), or clears it (empty file_id)
     */
    public function save_category_image()
    {
        $cat_id = ee()->input->post('cat_id');
        $file_id = (string) ee()->input->post('file_id');

        if (!ctype_digit((string) $cat_id) || !$this->hasPermission('can_edit_categories')) {
            $this->respond(false);
        }

        $category = ee('Model')->get('Category', $cat_id)->first();
        if (!$category) {
            $this->respond(false);
        }

        if ($file_id === '') {
            $category->cat_image = '';
        } else {
            if (!ctype_digit($file_id) || !ee('Model')->get('File', $file_id)->first()) {
                $this->respond(false);
            }
            $category->cat_image = '{file:' . $file_id . ':url}';
        }

        $category->save();
        $this->respond(true);
    }

    private function fileIdOf($value)
    {
        return preg_match('/^\{file:(\d+):url\}$/', (string) $value, $match) ? (int) $match[1] : 0;
    }

    private function respond($ok)
    {
        echo json_encode([$ok ? 'success' : 'failed']);
        exit;
    }



	/**
	 * generateSidebar
	 *
	 * Create CP sidebar
	 *
	 * @return void
	 */
	protected function generateSidebar($active = NULL)
	{
		$edit_link = 'categories/groups/edit/';

		
		ee()->javascript->set_global(
			'sets.importUrl',
			ee('CP/URL', 'channels/sets')->compile()
		);
		ee()->cp->add_js_script(array(
			'file' => array('cp/channel/menu'),
		));

		$sidebar = ee('CP/Sidebar')->make();
		$header = $sidebar->addHeader(lang('category_groups'));

		$list = $header->addFolderList('categories')
			->withNoResultsText(sprintf(lang('no_found'), lang('category_groups')));

		if ($this->hasPermission('can_delete_categories'))
		{
			$list->withRemoveUrl(ee('CP/URL')->make('addons/settings/'.$this->module_name.'/remove'))
				->withRemovalKey('content_id');
		}

		$groups = ee('Model')->get('CategoryGroup')
			->filter('site_id', ee()->config->item('site_id'))
			->order('group_name')
			->all();

		foreach ($groups as $group)
		{
			$group_name = htmlentities($group->group_name, ENT_QUOTES, 'UTF-8');

			$item = $list->addItem(
				$group_name,
				ee('CP/URL')->make('addons/settings/'.$this->module_name, array('group_id' => $group->getId()))
			);

			if ( ! $this->hasPermission('can_edit_categories'))
			{
				$item->cannotEdit();
			}
			else
			{
				$item->withEditUrl(
					ee('CP/URL')->make($edit_link . $group->getId())
				);
			}

			if ( ! $this->hasPermission('can_delete_categories'))
			{
				$item->cannotRemove();
			}
			else
			{
				$item->withRemoveConfirmation(
					lang('category_layouts') . ': <b>' . $group_name . '</b>'
				)->identifiedBy($group->getId());
			}

			if ($active == $group->getId())
			{
				$item->isActive();
			}
			else
			{
				$item->isInactive();
			}
		}
	}
	
	private function hasPermission() 
	{
		$which = func_get_args();
		return ee('Permission')->hasAll($which);
	
	}
}

