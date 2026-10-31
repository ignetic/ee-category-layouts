
// Category Layouts - menus_ee4.js

var layouts_url = '<?= $layouts_url ?>';

if (/\/cp\/categories\/group/.test(window.location.href) 
	|| /\/cp\/categories\/(edit|create)\//.test(window.location.href)
	|| /\/cp\/addons\/settings\/category_layouts/.test(window.location.href)
)
{
	if ($('.box.sidebar .layout-set').length == 0) {
		$('.box.sidebar .folder-list').find('li[data-content_id], div[data-content_id]').each(function (){
			var group_id = $(this).data('content_id');
			var attrs = {title: 'Layouts', href: '<?= $layouts_url ?>&group_id='+group_id};
			if (group_id) {
				var $layout = $(this).find('.toolbar .edit').clone(true);
				if ($layout.is('a')) {
					$layout.attr('class', 'layout-set button button--default').attr(attrs);
				} else {
					$layout.attr('class', 'layout-set').find('a').attr(attrs);
				}
				$(this).find('.toolbar .edit').after($layout);
			}
		});
		$('head').append('<style>.sidebar .folder-list .act .layout-set a:before {content:"\\f247"}}</style>');
	}
}


if (/\/cp\/categories\/group/.test(window.location.href)) {
	var group_id = '<?= $group_id ?>';

	// Narrow screens: the controls drop onto their own line under the category's name
	$('head').append('<style>@media (max-width: 900px) {'
		+ '.js-nestable-categories .list-item:has(> .cat-input) { flex-wrap: wrap; }'
		+ '.js-nestable-categories .list-item > .cat-input { order: 10; flex: 0 0 100%; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 4px; margin: 8px 0 0; padding-left: 8px; }'
		+ '.js-nestable-categories .list-item > .cat-input input[type="text"], .js-nestable-categories .list-item > .cat-input select { flex: 1 1 140px; min-width: 0; }'
		+ '}</style>');

	var saved = function($row, ok) {
		$row.find('.cat-input-status').remove();
		$row.find('> .list-item .cat-input').append($('<span class="cat-input-status"></span>').text(ok ? 'Saved' : 'Not saved').css({ marginLeft: '8px', color: ok ? '' : '#c00' }));
	};

	var postSave = function(action, data, $row, done) {
		$.post(layouts_url + '/' + action, data)
			.done(function(result) {
				var ok = false;
				try { ok = JSON.parse(result)[0] === 'success'; } catch (e) { ok = result && result[0] === 'success'; }
				saved($row, ok);
				if (ok && done) done();
			})
			.fail(function() { saved($row, false); });
	};

	var rows = function() {
		return $('.js-nestable-categories .list-group li');
	};

	var clearInputs = function() {
		$('.cat-input').remove();
	};

	// Text fields and dropdowns: a control and a Save button in each row
	var editField = function(field_id, options) {
		$.get(layouts_url + '/category_field_data/' + group_id + '/' + field_id, function(data) {
			var categories = JSON.parse(data);

			rows().each(function() {
				var $row = $(this);
				var cat_id = $row.data('id');
				var content = categories[cat_id] || '';
				var $control;

				if (options) {
					$control = $('<select></select>');
					$.each(options, function(value, label) {
						$control.append($('<option></option>').val(value).text(label));
					});
				} else {
					$control = $('<input type="text" class="cat-input-field">');
				}
				$control.val(content);

				var $save = $('<a href="#" class="button button--small button--primary">Save</a>').hide();
				$control.on('keyup change', function() { $save.show(); });
				$save.on('click', function(e) {
					e.preventDefault();
					postSave('save_category_field_data', { cat_id: cat_id, field_id: field_id, content: $control.val() }, $row, function() { $save.hide(); });
				});

				$('<div class="list-item__content-right cat-input"></div>').append($control, ' ', $save)
					.insertAfter($row.find('> .list-item .list-item__content').first());
			});
		});
	};

	// EE's file picker isn't on this page, so its modal, settings and scripts are added when first needed
	var loadScript = function(src) {
		var loaded = $.Deferred();
		var script = document.createElement('script');
		script.src = src;
		script.onload = function() { loaded.resolve(); };
		script.onerror = function() { loaded.reject(); };
		document.head.appendChild(script);
		return loaded.promise();
	};

	// EE's picker.js still looks for the old .filter-bar (as of EE 7.5.28), so its filters would
	// leave the modal and its search does nothing. These load them inside the modal instead.
	var bindPickerFilters = function() {
		var pending = null;
		var reload = function(from, url) {
			var $box = $(from).closest('.modal-file').find('div.box').first();
			// Only the latest search or filter counts: an earlier reply must not replace it
			if (pending) {
				pending.abort();
			}
			pending = $.get(url).done(function(html) {
				pending = null;
				$box.html(html);
				// An empty result shows EE's upload box, which only draws itself when told to
				FileField.renderFields($box);
			});
		};
		$('.modal-file')
			.on('click', '.filter-search-bar a[href]', function(e) {
				var url = $(this).attr('href');
				if (url && url !== '#') {
					e.preventDefault();
					reload(this, url);
				}
			})
			.on('submit', 'form', function(e) {
				var $filters = $('.filter-search-bar :input[name]', this);
				if ($filters.filter('[name="filter_by_keyword"]').length) {
					e.preventDefault();
					// picker.js also handles this submit, without the keyword, and reloads the full list
					e.stopImmediatePropagation();
					reload(this, $(this).attr('action') + '&' + $filters.serialize());
				}
			});
	};

	var pickerReady = null;
	var loadPicker = function() {
		pickerReady = pickerReady || $.getJSON(layouts_url + '/file_picker').then(function(picker) {
			if (!$('.modal-file').length) {
				$('body').append(picker.modal);
			}
			bindPickerFilters();
			$.extend(true, EE, picker.globals);
			// In order: each script relies on the one before
			return picker.scripts.reduce(function(chain, src) {
				return chain.then(function() { return loadScript(src); });
			}, $.Deferred().resolve().promise()).then(function() {
				return picker;
			});
		});
		return pickerReady;
	};

	// Category images: a thumbnail, or "No image", with Choose and Remove
	var editImages = function(picker) {
		$.get(layouts_url + '/category_image_data/' + group_id, function(data) {
			var categories = JSON.parse(data);

			rows().each(function() {
				var $row = $(this);
				var cat_id = $row.data('id');
				var image = categories[cat_id] || { set: false, thumb: '' };
				var $preview = $('<span class="cat-input-image"></span>').css({ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '44px', height: '44px', marginRight: '8px', verticalAlign: 'middle', fontSize: '11px', textAlign: 'center' });
				var $remove = $('<a href="#" class="button button--small button--default">Remove</a>');

				var show = function(thumb, isSet) {
					$preview.empty();
					if (isSet && thumb) {
						$preview.append($('<img alt="">').attr('src', thumb).css({ maxWidth: '100%', maxHeight: '100%' }));
					} else {
						$preview.text(isSet ? 'Image' : 'No image');
					}
					$remove.toggle(isSet);
				};
				show(image.thumb, image.set);

				$remove.on('click', function(e) {
					e.preventDefault();
					postSave('save_category_image', { cat_id: cat_id, file_id: '' }, $row, function() { show('', false); });
				});

				var $choose = $('<a class="m-link filepicker button button--small button--default" rel="modal-file">Choose</a>').attr('href', picker.url);
				$choose.FilePicker({
					callback: function(file, picker) {
						picker.modal.find('.m-close').click();
						postSave('save_category_image', { cat_id: cat_id, file_id: file.file_id }, $row, function() {
							show(file.thumb_path || file.path, true);
						});
					}
				});

				$('<div class="list-item__content-right cat-input"></div>').append($preview, $choose, ' ', $remove)
					.insertAfter($row.find('> .list-item .list-item__content').first());
			});
		});
	};

	$.get( layouts_url+'/category_field_list/'+group_id, function( menu_data ) {

		var $select = $(menu_data);

		$select.on('change' , function() {
			var field_id = $(this).val();
			var options = $(this).find('option:selected').data('options');

			clearInputs();

			if (field_id === 'cat_image') {
				loadPicker().done(editImages).fail(function() {
					$select.after($('<span class="cat-input"></span>').text('The file picker could not be loaded.'));
				});
			} else if (field_id) {
				editField(field_id, options);
			}
		});

		$('.panel-heading .title-bar__title').after($select);
	});

}
