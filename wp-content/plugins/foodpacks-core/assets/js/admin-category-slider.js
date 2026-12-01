(function ($) {
	'use strict';

	var $list = $('#fp-cadm-list');
	var tpl = $('#fp-cadm-tpl').html() || '';

	function reindex() {
		$list.find('.fp-cadm-card').each(function (i) {
			var $card = $(this);
			$card.attr('data-index', i);
			$card.find('.fp-cadm-num').text(i + 1);
			$card.find('[name^="fp_cat_items["]').each(function () {
				var name = $(this).attr('name');
				$(this).attr('name', name.replace(/fp_cat_items\[[^\]]+\]/, 'fp_cat_items[' + i + ']'));
			});
		});
	}

	function syncCardIcon($card) {
		var imgUrl = $card.find('.fp-cadm-img-url').val();
		var $mini = $card.find('.fp-cadm-mini-icon');
		if (imgUrl) {
			$mini.html('<img src="' + imgUrl + '" alt="">');
		} else {
			var key = $card.find('.fp-cadm-icon-select').val();
			var svg = $('#fp-cadm-svg-map [data-icon-key="' + key + '"]').html() || '';
			$mini.html(svg);
		}
	}

	$list.on('input', '.fp-cadm-title-input', function () {
		var val = $.trim($(this).val()).replace(/\s+/g, ' ');
		$(this).closest('.fp-cadm-card').find('.fp-cadm-preview-title').text(val || 'Category Item');
	});

	$list.on('change', '.fp-cadm-icon-select', function () {
		var $card = $(this).closest('.fp-cadm-card');
		if (!$card.find('.fp-cadm-img-url').val()) {
			syncCardIcon($card);
		}
	});

	$list.on('click', '.fp-cadm-pick-img', function (e) {
		e.preventDefault();
		var $card = $(this).closest('.fp-cadm-card');
		var frame = wp.media({
			title: fpCatAdmin.mediaTitle,
			button: { text: fpCatAdmin.mediaButton },
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			$card.find('.fp-cadm-img-id').val(att.id);
			$card.find('.fp-cadm-img-url').val(att.url);
			$card.find('.fp-cadm-clear-img').show();
			syncCardIcon($card);
		});
		frame.open();
	});

	$list.on('click', '.fp-cadm-clear-img', function (e) {
		e.preventDefault();
		var $card = $(this).closest('.fp-cadm-card');
		$card.find('.fp-cadm-img-id').val('0');
		$card.find('.fp-cadm-img-url').val('');
		$(this).hide();
		syncCardIcon($card);
	});

	$list.on('click', '.fp-cadm-up', function () {
		var $card = $(this).closest('.fp-cadm-card');
		var $prev = $card.prev('.fp-cadm-card');
		if ($prev.length) {
			$card.insertBefore($prev);
			reindex();
		}
	});

	$list.on('click', '.fp-cadm-down', function () {
		var $card = $(this).closest('.fp-cadm-card');
		var $next = $card.next('.fp-cadm-card');
		if ($next.length) {
			$card.insertAfter($next);
			reindex();
		}
	});

	$list.on('click', '.fp-cadm-del', function () {
		if ($list.find('.fp-cadm-card').length <= 1) {
			window.alert(fpCatAdmin.minItems);
			return;
		}
		if (window.confirm(fpCatAdmin.confirmDel)) {
			$(this).closest('.fp-cadm-card').fadeOut(150, function () {
				$(this).remove();
				reindex();
			});
		}
	});

	$('#fp-cadm-add').on('click', function () {
		var idx = $list.find('.fp-cadm-card').length;
		var html = tpl.replace(/__INDEX__/g, String(idx));
		var $node = $(html).hide();
		$list.append($node);
		reindex();
		$node.fadeIn(180);
	});

	$('#fp-cadm-reset').on('click', function (e) {
		if (!window.confirm(fpCatAdmin.confirmReset)) {
			e.preventDefault();
		}
	});
})(jQuery);
