const TTFavicon = {
  _canvas: null,
  _ctx: null,
  _baseImage: null,
  _faviconLink: null,
  _pollTimer: null,
  _pollInterval: 15000,

  async init(logoUrl) {
    this._canvas = document.createElement('canvas');
    this._canvas.width = 32;
    this._canvas.height = 32;
    this._ctx = this._canvas.getContext('2d');

    this._faviconLink = document.querySelector('link[rel="icon"]');
    if (!this._faviconLink) {
      this._faviconLink = document.createElement('link');
      this._faviconLink.rel = 'icon';
      this._faviconLink.type = 'image/png';
      document.head.appendChild(this._faviconLink);
    }

    const src = logoUrl || '../favicon.png';
    try {
      const img = await new Promise((resolve, reject) => {
        const i = new Image();
        if (logoUrl) i.crossOrigin = 'anonymous';
        i.onload = () => resolve(i);
        i.onerror = reject;
        i.src = src;
      });
      this._baseImage = img;
    } catch {}

    this._redraw(0);
  },

  _redraw(count) {
    const ctx = this._ctx;
    const cv = this._canvas;
    ctx.clearRect(0, 0, 32, 32);

    if (this._baseImage) {
      const s = Math.min(32 / this._baseImage.width, 32 / this._baseImage.height);
      const w = this._baseImage.width * s;
      const h = this._baseImage.height * s;
      ctx.drawImage(this._baseImage, (32 - w) / 2, (32 - h) / 2, w, h);
    }

    if (count > 0) {
      const text = count > 99 ? '99+' : String(count);
      ctx.save();
      ctx.beginPath();
      ctx.arc(26, 6, 9, 0, Math.PI * 2);
      ctx.fillStyle = '#DC2626';
      ctx.fill();
      ctx.strokeStyle = '#ffffff';
      ctx.lineWidth = 1.5;
      ctx.stroke();
      ctx.fillStyle = '#ffffff';
      ctx.font = text.length > 1 ? 'bold 8px Inter, sans-serif' : 'bold 10px Inter, sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(text, 26, 7);
      ctx.restore();
    }

    if (this._faviconLink) {
      this._faviconLink.href = cv.toDataURL('image/png');
    }
  },

  setBadge(count) {
    this._redraw(count);
  },

  startPolling(interval) {
    if (interval) this._pollInterval = interval;
    this._stopPolling();
    this._poll();
  },

  stopPolling() {
    this._stopPolling();
  },

  _stopPolling() {
    if (this._pollTimer) {
      clearTimeout(this._pollTimer);
      this._pollTimer = null;
    }
  },

  async _poll() {
    try {
      const pending = await TT.listOrders({ status: 'pending,paid,preparing', limit: 99 });
      this.setBadge(pending.length);
    } catch {}
    this._pollTimer = setTimeout(() => this._poll(), this._pollInterval);
  },
};
