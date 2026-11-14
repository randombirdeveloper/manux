export class DiscoveryTelemetry {
  constructor(controller) {
    this.controller = controller;
    this.container = controller.container;
    this.visibleTimers = controller.visibleTimers;
    this.pendingTelemetryEvents = controller.pendingTelemetryEvents;
    this.telemetryObserver = null;
    this.telemetryInterval = null;
  }

  setup() {
    if (this.controller.userId <= 0 || !this.controller.learnFromBehavior || !window.IntersectionObserver) return;

    this.telemetryObserver = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        const threadId = entry.target.getAttribute('data-thread-id');
        if (!threadId || threadId === '0') return;

        if (entry.isIntersecting && !document.hidden) {
          if (!this.visibleTimers.has(threadId)) {
            const timer = setTimeout(() => {
              this.queueTelemetryEvent({
                event_type: 'impression',
                thread_id: parseInt(threadId, 10),
              });
              this.visibleTimers.delete(threadId);
            }, 1000);
            this.visibleTimers.set(threadId, timer);
          }
        } else {
          if (this.visibleTimers.has(threadId)) {
            clearTimeout(this.visibleTimers.get(threadId));
            this.visibleTimers.delete(threadId);
          }
        }
      });
    }, { threshold: 0.5 });

    this.container.querySelectorAll('.feed-card').forEach((card) => {
      this.observeCard(card);
    });

    this.telemetryInterval = window.setInterval(() => this.flushTelemetry(), 5000);
  }

  observeCard(cardEl) {
    if (this.telemetryObserver) {
      this.telemetryObserver.observe(cardEl);
    }
  }

  queueTelemetryEvent(event) {
    this.pendingTelemetryEvents.push(event);
    if (this.pendingTelemetryEvents.length > 100) {
      this.pendingTelemetryEvents.splice(0, this.pendingTelemetryEvents.length - 100);
    }
    if (this.pendingTelemetryEvents.length >= 10) {
      this.flushTelemetry();
    }
  }

  async flushTelemetry(useBeacon = false) {
    if (this.pendingTelemetryEvents.length === 0) return;

    const events = this.pendingTelemetryEvents.splice(0, 20);
    const payload = JSON.stringify({ events });

    const eventsEndpoint = this.controller.container?.getAttribute('data-events-endpoint')
      || window.__appConfig?.api?.feedEvents
      || '/api/v1/feed/events';
    if (!eventsEndpoint) return;
    try {
      await this.controller.request(eventsEndpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: payload,
        keepalive: useBeacon,
      });
    } catch (e) {
      if (!useBeacon) {
        this.pendingTelemetryEvents.unshift(...events);
      }
    }
  }

  destroy() {
    this.telemetryObserver?.disconnect();
    if (this.telemetryInterval) window.clearInterval(this.telemetryInterval);
  }
}
