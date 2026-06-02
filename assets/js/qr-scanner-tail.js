// Store reference to jsQR
var _jsQR = window.jsQR;
delete window.jsQR; // clean up global

var _stream = null;
var _animFrame = null;
var _video = null;
var _canvas = null;
var _ctx = null;
var _callbacks = null;

function _scanFrame() {
  if (!_stream || !_video || _stream.getVideoTracks().length === 0) return;
  try {
    _canvas.width = _video.videoWidth || 640;
    _canvas.height = _video.videoHeight || 640;
    _ctx.drawImage(_video, 0, 0, _canvas.width, _canvas.height);
    var imageData = _ctx.getImageData(0, 0, _canvas.width, _canvas.height);
    var result = _jsQR(imageData.data, imageData.width, imageData.height);
    if (result && result.data) {
      if (_callbacks && _callbacks.onDecode) _callbacks.onDecode(result.data);
      return;
    }
  } catch (e) { /* ignore frame errors */ }
  _animFrame = requestAnimationFrame(_scanFrame);
}

window.TTQR = {
  start: function (videoEl, callbacks) {
    _callbacks = callbacks || {};
    _video = videoEl;
    _canvas = document.createElement('canvas');
    _ctx = _canvas.getContext('2d', { willReadFrequently: true });

    var hintEl = document.getElementById('qrScannerHint');
    if (hintEl) hintEl.textContent = 'Loading camera\u2026';

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      var err = 'Camera not supported on this device.';
      if (hintEl) hintEl.textContent = err;
      if (_callbacks.onError) _callbacks.onError(err);
      return;
    }

    navigator.mediaDevices.getUserMedia({
      video: { facingMode: { ideal: 'environment' }, width: { ideal: 640 }, height: { ideal: 640 } }
    }).then(function (stream) {
      _stream = stream;
      _video.srcObject = stream;
      _video.play();
      _video.onloadedmetadata = function () {
        if (hintEl) hintEl.textContent = 'Point camera at a TapTapos QR code';
        _scanFrame();
      };
    }).catch(function (e) {
      var msg = e.name === 'NotAllowedError' ? 'Camera permission denied.' : 'Could not access camera.';
      if (hintEl) hintEl.textContent = msg;
      if (_callbacks.onError) _callbacks.onError(msg);
    });
  },

  stop: function () {
    if (_animFrame) { cancelAnimationFrame(_animFrame); _animFrame = null; }
    if (_stream) {
      _stream.getTracks().forEach(function (t) { t.stop(); });
      _stream = null;
    }
    if (_video) { _video.srcObject = null; _video = null; }
    _canvas = null; _ctx = null; _callbacks = null;
  },

  showHint: function (msg, duration) {
    var hintEl = document.getElementById('qrScannerHint');
    if (!hintEl) return;
    hintEl.textContent = msg;
    if (duration > 0) {
      setTimeout(function () {
        if (hintEl) hintEl.textContent = 'Point camera at a TapTapos QR code';
      }, duration);
    }
  }
};
})();