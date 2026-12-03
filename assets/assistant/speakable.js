$(document).ready(function() {
	const playChar = '&#9658;', stopChar = '&#9209;', settingsChar = '&#9881;';

	const toolbar = '<span class="section-reader"><a class="btn btn-primary section-toggle-play" href="javascript: void()">' + playChar + '</a> <a class="btn btn-info section-control" href="javascript: void()">' + settingsChar + '</a> <a href="" class="btn btn-success goto-assistant-toc" href="javascript: void()"><span class="uil uil-angle-up"></span></a></span>';

	var speakIn = $('textarea.form-control');
	if (speakIn.length) $(window).on("unload", function() { $('#cancel').trigger('click'); }); //stop playing and unload on close / navigate away

	function safeScrollWithOffset(element) {
		element.scrollIntoView();
	}

	if (!$('#toc-loader').length)
		$('#content .content-wrap').prepend('<div id="amadeus-assistant-toc" class="container assistant content-box mt-3"><h3>On This Page</h3></div>');

	var useUL = $('#toc-loader').hasClass('ul-not-ol');
	var noVoice = $('#toc-loader').hasClass('no-voice');
	const toc = $(useUL ? '<ul></ul>' : '<ol></ol>').appendTo($('#amadeus-assistant-toc'));

	const items = $('#content .container:not(.assistant), #content .content-box:not(.assistant)');
	const sections = [];
	const multipleEngages = $('#content .engage').length > 1;

	$.each(items, (idx, itm) => {
		if (itm.innerHTML.includes('id="engages"')) return; //TODO: RCA: fix nested section via a css filter once we find where it's coming from

		var section = $(itm);

		var heading = $('h2:first, .assistant-heading', section);
		if (!heading.length) return;

		if (multipleEngages && heading.is('h2')) return;

		let html = heading.html(), txt = heading.text();
		if (html.includes('"number"')) {
			txt = $($(html).remove('span.number')[1]).text();
		}

		var menu = $('<li class="level-' + heading[0].tagName.toLowerCase() + '"><a class="jump-to-heading" href="javascript: void(0);">' + txt + '</a>' + (noVoice ? '' :
			'<a href="javascript: void(0);" style="float: right;" class="btn btn-primary start-playing">' + playChar + '</a></li>'));

		menu.appendTo(toc);
		menu.data('block', section);

		if (!noVoice) {
			section.data('menu', $('.start-playing', menu));
			const bar = $(toolbar);
			if ($('#amadeus-assistant-toc', section).length)
				bar.addClass('mt-4 me-4');
			section.prepend(bar);

			section.data('toggle', $('.section-toggle-play', section));
		}

		sections.push(section);
	});

	$('.goto-assistant-toc').click(function() { safeScrollWithOffset($('#amadeus-assistant-toc')[0]); });

	$('#amadeus-assistant-toc .jump-to-heading').click(jumpTo);

	function jumpTo(ev) {
		var menu = $(ev.originalEvent.target);
		var section = menu.closest('li').data('block');
		safeScrollWithOffset(section[0]);
		return section;
	}

	$('.section-control').click(jumpToControls);

	function jumpToControls(ev) {
		var controls = $('#assistant');
		safeScrollWithOffset(controls[0]);
	}

	$('#amadeus-assistant-toc .start-playing').click(playBlock);
	
	function playBlock(ev) {
		var section = jumpTo(ev);
		playSection(section);
	};

	$('.section-toggle-play').click(sectionTogglePlay);

	function sectionTogglePlay(ev) {
		var section = $(ev.originalEvent.target).closest('.container, .content-box');
		playSection(section);
	}

	function playSection(section) {
		var menu = section.data('menu');
		var toggle = section.data('toggle');

		var toPause = menu.data('is-playing') == 'yes';
		var newText = toPause ? playChar : stopChar;

		clearSectionPlayStatus();

		menu.data('is-playing', toPause ? 'no' : 'yes');
		menu.html(newText);
		toggle.html(newText);

		stopSpeaking();

		if (!toPause)
			speak('Reading out the section', section, true);
	}

	function stopSpeaking() {
		$('#cancel').trigger('click');
	}
	
	function speak(prelude, section, autoPlay) {
		var content = section.text();
		content = content.substring(4);

		speakIn.val(prelude + "\r\n\r\n" + content);

		$('#speech').show();

		if (autoPlay) $('#start').trigger('click');
	}

	function clearSectionPlayStatus() {
		sections.forEach((section, idx) => {
			var menu = section.data('menu');
			var toggle = section.data('toggle');
	
			menu.html(playChar);
			toggle.html(playChar);
		});
	}

	if (sections.length) $('#toc-loader').remove(); else $('#toc-loader').closest('section').hide();
	$('#speech').hide();
});
