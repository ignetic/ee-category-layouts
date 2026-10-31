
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

	$.get( layouts_url+'/category_field_list/'+group_id, function( menu_data ) {

		$select = $(menu_data);

		$select.on('change' , function() {
			var field_id = $(this).val();

			if (!field_id) {
				$('.js-nestable-categories .list-group li .cat-input').remove();
				return false;
			}

			$.get( layouts_url+'/category_field_data/'+group_id+'/'+field_id, function( data ) {

				var categories = JSON.parse(data);

				$('.js-nestable-categories .list-group li').each(function() {

					var cat_id = $(this).data('id');
					var content = categories[cat_id] || '';
					var $input = $(this).find('> .list-item .cat-input input');

					if ($input.length) {
						$input.val(content).attr('data-field-id', field_id).data('field-id', field_id);
					} else {
						input = '<div class="list-item__content-right cat-input"><input type="text" value="' + content + '" data-field-id="' + field_id + '" class="cat-input"><i class="button button--action button--small fal fa-check hidden"></i></div>';
						$(this).find('> .list-item .list-item__content').after(input);
					}

					$(this).find('.cat-input .button').hide();
				});

				$('.js-nestable-categories .list-group li .cat-input input').on('keyup change', function() {
					if ($(this).val() !== '') {
						$(this).next('.button').show();
					}
				});

				$('.js-nestable-categories .list-group li .cat-input .button').on('click', function() {

					var $this = $(this);
					var $input = $(this).prev('input');
					var cat_id = $(this).closest('li').data('id');
					var field_id = $input.data('field-id');
					var content = $input.val();

					$.post( layouts_url+'/save_category_field_data', { cat_id: cat_id, field_id: field_id, content: content }, function( update_data ) {
						console.log(update_data);
						
						$this.hide();
					});

				});

			});

		});

		//$select.appendTo('.panel-heading .title-bar__title');
		$('.panel-heading .title-bar__title').after($select);
	});

}
