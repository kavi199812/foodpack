(function ($) {
	'use strict';

	var $list = $('#fp-adm-slides-list');
	var tpl = $('#fp-adm-slide-tpl').html() || '';

	function reindexSlides() {
		$list.find('.fp-adm-slide').each(function (i) {
			var $card = $(this);
			$card.attr('data-index', i);
			$card.find('.fp-adm-slide__num').text(i + 1);
			$card.find('[name^="fp_slides["]').each(function () {
				var name = $(this).attr('name');
				$(this).attr('name', name.replace(/fp_slides\[[^\]]+\]/, 'fp_slides[' + i + ']'));
			});
		});
	}

	// Update preview title live when typing headline.
	$list.on('input', '.fp-adm-title-input', function () {
		var val = $.trim($(this).val()).replace(/\s+/g, ' ');
		$(this).closest('.fp-adm-slide').find('.fp-adm-slide__preview-title').text(val || 'New Slide');
	});

	// Media picker for Desktop or Mobile slide image.
	$list.on('click', '.fp-adm-pick-img', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.fp-adm-media-box');
		var frame = wp.media({
			title: fpHeroAdmin.mediaTitle,
			button: { text: fpHeroAdmin.mediaButton },
			multiple: false,
			library: { type: 'image' }
		});
		frame.on('select', function () {
			var att = frame.state().get('selection').first().toJSON();
			$box.find('.fp-adm-img-id').val(att.id);
			$box.find('.fp-adm-img-url').val(att.url);
			$box.find('.fp-adm-preview').addClass('has-img').html('<img src="' + att.url + '" alt="">');
		});
		frame.open();
	});

	// Clear image.
	$list.on('click', '.fp-adm-clear-img', function (e) {
		e.preventDefault();
		var $box = $(this).closest('.fp-adm-media-box');
		var isMob = $box.find('.fp-adm-preview--sm').length > 0;
		$box.find('.fp-adm-img-id').val('0');
		$box.find('.fp-adm-img-url').val('');
		$box.find('.fp-adm-preview').removeClass('has-img').html(
			'<span>' + (isMob ? 'Auto from desktop image' : 'No image selected') + '</span>'
		);
	});

	// Move up / down.
	$list.on('click', '.fp-adm-move-up', function () {
		var $card = $(this).closest('.fp-adm-slide');
		var $prev = $card.prev('.fp-adm-slide');
		if ($prev.length) {
			$card.insertBefore($prev);
			reindexSlides();
		}
	});
	$list.on('click', '.fp-adm-move-down', function () {
		var $card = $(this).closest('.fp-adm-slide');
		var $next = $card.next('.fp-adm-slide');
		if ($next.length) {
			$card.insertAfter($next);
			reindexSlides();
		}
	});

	// Remove slide.
	$list.on('click', '.fp-adm-remove', function () {
		if ($list.find('.fp-adm-slide').length <= 1) {
			window.alert(fpHeroAdmin.minSlides);
			return;
		}
		if (window.confirm(fpHeroAdmin.confirmDel)) {
			$(this).closest('.fp-adm-slide').slideUp(180, function () {
				$(this).remove();
				reindexSlides();
			});
		}
	});

	// Add slide.
	$('#fp-adm-add-slide').on('click', function () {
		var idx = $list.find('.fp-adm-slide').length;
		var html = tpl.replace(/__INDEX__/g, String(idx));
		var $node = $(html).hide();
		$list.append($node);
		reindexSlides();
		$node.slideDown(200);
	});

	// Confirm reset.
	$('#fp-adm-reset-btn').on('click', function (e) {
		if (!window.confirm(fpHeroAdmin.confirmReset)) {
			e.preventDefault();
		}
	});
})(jQuery);
