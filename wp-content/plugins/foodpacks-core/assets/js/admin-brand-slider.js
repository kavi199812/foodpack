(function ($) {
	'use strict';

	var $list = $('#fp-badm-list');
	var tpl = $('#fp-badm-tpl').html() || '';

	function reindex() {
		$list.find('.fp-badm-card').each(function (i) {
			var $card = $(this);
			$card.attr('data-index', i);
			$card.find('.fp-cadm-num, .fp-badm-num').text(i + 1);
			$card.find('[name^="fp_brand_items["]').each(function () {
				var name = $(this).attr('name');
				$(this).attr('name', name.replace(/fp_brand_items\[[^\]]+\]/, 'fp_brand_items[' + i + ']'));
			});
		});
	}

	function setCardLogo($card, att) {
		var url = (att.sizes && att.sizes.medium && att.sizes.medium.url) ? att.sizes.medium.url : att.url;
		var label = att.title || att.filename || '';
		$card.find('.fp-badm-img-id').val(att.id || 0);
		$card.find('.fp-badm-img-url').val(url || '');
		$card.find('.fp-badm-thumb').removeClass('is-empty').html($('<img>', { src: url, alt: label }));
		var $nameInput = $card.find('.fp-badm-name-input');
		if (!$.trim($nameInput.val()) && label) {
			$nameInput.val(label).trigger('input');
		}
	}

	$list.on('input', '.fp-badm-name-input', function () {
		var val = $.trim($(this).val());
		$(this).closest('.fp-badm-card').find('.fp-badm-preview-name').text(val || fpBrandAdmin.defaultLabel);
	});

	$list.on('click', '.fp-badm-pick-one', function (e) {
		e.preventDefault();
		var $card = $(this).closest('.fp-badm-card');
		var frame = wp.media({
			title: fpBrandAdmin.mediaOneTitle,
			button: { text: fpBrandAdmin.mediaOneButton },
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			setCardLogo($card, att);
		});
		frame.open();
	});

	$('#fp-badm-add-multi').on('click', function (e) {
		e.preventDefault();
		var frame = wp.media({
			title: fpBrandAdmin.mediaMultiTitle,
			button: { text: fpBrandAdmin.mediaMultiButton },
			multiple: true,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var selection = frame.state().get('selection').toJSON();
			selection.forEach(function (att) {
				var idx = $list.find('.fp-badm-card').length;
				var html = tpl.replace(/__INDEX__/g, String(idx));
				var $node = $(html);
				setCardLogo($node, att);
				$list.append($node);
			});
			reindex();
		});
		frame.open();
	});

	$('#fp-badm-add-blank').on('click', function () {
		var idx = $list.find('.fp-badm-card').length;
		var html = tpl.replace(/__INDEX__/g, String(idx));
		var $node = $(html).hide();
		$list.append($node);
		reindex();
		$node.fadeIn(180);
	});

	$list.on('click', '.fp-badm-up', function () {
		var $card = $(this).closest('.fp-badm-card');
		var $prev = $card.prev('.fp-badm-card');
		if ($prev.length) {
			$card.insertBefore($prev);
			reindex();
		}
	});

	$list.on('click', '.fp-badm-down', function () {
		var $card = $(this).closest('.fp-badm-card');
		var $next = $card.next('.fp-badm-card');
		if ($next.length) {
			$card.insertAfter($next);
			reindex();
		}
	});

	$list.on('click', '.fp-badm-del', function () {
		if (window.confirm(fpBrandAdmin.confirmDel)) {
			$(this).closest('.fp-badm-card').fadeOut(150, function () {
				$(this).remove();
				reindex();
			});
		}
	});

	$('#fp-badm-reset').on('click', function (e) {
		if (!window.confirm(fpBrandAdmin.confirmReset)) {
			e.preventDefault();
		}
	});
})(jQuery);
