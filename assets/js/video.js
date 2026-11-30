(function () {
	'use strict';
	var videoContainer = document.querySelector('.kcsmm-video');
	if (!videoContainer) {
		return;
	}
	var connection = navigator.connection || {};
	var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var smallScreen = window.matchMedia && window.matchMedia('(max-width: 767px)').matches;
	var saveData = connection.saveData || /(^|-)2g$/.test(connection.effectiveType || '');
	if (reducedMotion || smallScreen || saveData) {
		videoContainer.parentNode.removeChild(videoContainer);
		return;
	}
	var iframe = videoContainer.querySelector('iframe[data-src]');
	if (iframe) {
		iframe.src = iframe.getAttribute('data-src');
		return;
	}
	var video = videoContainer.querySelector('video[data-src]');
	if (video) {
		video.src = video.getAttribute('data-src');
		var playback = video.play();
		if (playback && playback.catch) {
			playback.catch(function () {});
		}
	}
})();
