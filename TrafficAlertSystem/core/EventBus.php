<?php
/**
 * EventBus - The central publish-subscribe event distribution system
 * 
 * Implements:
 * - Observer Pattern: subscribers register and unregister for events
 * - Bounded Queue: prevents system overload during event floods
 * - Priority-based event dropping: CRITICAL events stay, routine ones are dropped
 * - Async/deferred processing via database for reliability
 */
class EventBus
{
    private array $subscribers = [];        // Map of event_type => [IEventSubscriber]
    private array $eventQueue = [];         // Queue of EventEnvelope objects
    private int $maxQueueSize;              // Maximum events to queue (Bounded Queue tactic)
    private mysqli $db;
    private int $eventCount = 0;            // Total events processed
    private int $droppedCount = 0;          // Total events dropped due to queue overflow
    
    private const EVENT_PRIORITY = [
        'CongestionAlertEvent' => 10,       // CRITICAL
        'SpeedViolationEvent' => 8,         // HIGH
        'TrafficClearedEvent' => 5,         // MEDIUM
        'VehicleDetectedEvent' => 2         // LOW
    ];
    
    public function __construct(mysqli $db, int $maxQueueSize = 10000)
    {
        $this->db = $db;
        $this->maxQueueSize = $maxQueueSize;
    }
    
    /**
     * Subscribe a handler to an event type
     * 
     * @param string $eventType The event class name to subscribe to
     * @param IEventSubscriber $subscriber The subscriber to add
     */
    public function subscribe(string $eventType, IEventSubscriber $subscriber): void
    {
        if (!isset($this->subscribers[$eventType])) {
            $this->subscribers[$eventType] = [];
        }
        
        // Prevent duplicate subscriptions
        $subscriberId = $subscriber->getSubscriberId();
        foreach ($this->subscribers[$eventType] as $existing) {
            if ($existing->getSubscriberId() === $subscriberId) {
                return;
            }
        }
        
        $this->subscribers[$eventType][] = $subscriber;
        error_log("[EventBus] {$subscriber->getSubscriberId()} subscribed to {$eventType}");
    }
    
    /**
     * Unsubscribe a handler from an event type
     */
    public function unsubscribe(string $eventType, IEventSubscriber $subscriber): void
    {
        if (!isset($this->subscribers[$eventType])) {
            return;
        }
        
        $subscriberId = $subscriber->getSubscriberId();
        $this->subscribers[$eventType] = array_filter(
            $this->subscribers[$eventType],
            fn($s) => $s->getSubscriberId() !== $subscriberId
        );
    }
    
    /**
     * Publish an event to all interested subscribers
     * Implements bounded queue for overflow protection
     * 
     * @param object $event The event to publish
     * @param string $source_id The camera/source that generated this event
     * @param string $correlation_id Optional ID to group related events
     * @return EventEnvelope The wrapped event envelope
     */
    public function publish(
        object $event,
        string $source_id,
        string $correlation_id = null
    ): EventEnvelope {
        // Wrap event in envelope (Event Envelope Pattern)
        $envelope = new EventEnvelope($event, $source_id, $correlation_id);
        $eventType = $envelope->event_type;
        
        // Check queue capacity (Bounded Queue Tactic)
        if (count($this->eventQueue) >= $this->maxQueueSize) {
            $this->handleQueueOverflow($envelope);
            return $envelope;
        }
        
        // Add to queue
        $this->eventQueue[] = $envelope;
        
        // Log event to database
        $this->logEventToDatabase($envelope);
        
        // Deliver to all interested subscribers
        if (isset($this->subscribers[$eventType])) {
            foreach ($this->subscribers[$eventType] as $subscriber) {
                $this->deliverToSubscriber($envelope, $subscriber);
            }
        }
        
        // Remove from queue after processing
        array_shift($this->eventQueue);
        $this->eventCount++;
        
        return $envelope;
    }
    
    /**
     * Handle queue overflow by dropping lowest priority events
     * 
     * @param EventEnvelope $newEvent The incoming event that triggered overflow
     */
    private function handleQueueOverflow(EventEnvelope $newEvent): void
    {
        $newPriority = self::EVENT_PRIORITY[$newEvent->event_type] ?? 0;
        
        // Find the lowest priority event in queue
        $lowestPriority = PHP_INT_MAX;
        $lowestIndex = -1;
        
        foreach ($this->eventQueue as $index => $queuedEvent) {
            $priority = self::EVENT_PRIORITY[$queuedEvent->event_type] ?? 0;
            if ($priority < $lowestPriority) {
                $lowestPriority = $priority;
                $lowestIndex = $index;
            }
        }
        
        // Only drop if new event has higher priority
        if ($newPriority > $lowestPriority && $lowestIndex >= 0) {
            $dropped = array_splice($this->eventQueue, $lowestIndex, 1)[0];
            $this->droppedCount++;
            
            error_log(
                "[EventBus] Dropped low-priority event: {$dropped->event_type} " .
                "(priority: {$lowestPriority}) to make room for {$newEvent->event_type} " .
                "(priority: {$newPriority})"
            );
            
            // Log dropped event for audit
            $this->logDroppedEvent($dropped, "Queue overflow - lower priority");
        } else {
            $this->droppedCount++;
            error_log("[EventBus] Queue full. Rejected event: {$newEvent->event_type}");
            $this->logDroppedEvent($newEvent, "Queue overflow - same or lower priority");
        }
    }
    
    /**
     * Deliver an envelope to a single subscriber
     * Implements Idempotent Receiver Pattern
     */
    private function deliverToSubscriber(EventEnvelope $envelope, IEventSubscriber $subscriber): void
    {
        // Check if subscriber has already processed this event (Idempotent Receiver)
        if ($subscriber->hasProcessed($envelope->event_id)) {
            error_log(
                "[EventBus] Subscriber {$subscriber->getSubscriberId()} " .
                "already processed event {$envelope->event_id}. Skipping."
            );
            return;
        }
        
        try {
            $success = $subscriber->handleEvent($envelope);
            
            if ($success) {
                // Mark as processed to prevent duplicate handling
                $subscriber->markAsProcessed($envelope->event_id);
                error_log(
                    "[EventBus] Event {$envelope->event_id} delivered to " .
                    "{$subscriber->getSubscriberId()}"
                );
            }
        } catch (Exception $e) {
            error_log(
                "[EventBus] Error delivering event to {$subscriber->getSubscriberId()}: " .
                $e->getMessage()
            );
        }
    }
    
    /**
     * Log event to database for audit trail
     */
    private function logEventToDatabase(EventEnvelope $envelope): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO event_log (event_id, correlation_id, event_type, source_id, payload, created_at) " .
            "VALUES (?, ?, ?, ?, ?, NOW())"
        );
        
        if (!$stmt) {
            error_log("[EventBus] Prepare failed: " . $this->db->error);
            return;
        }
        
        $payload = $envelope->toJSON();
        $stmt->bind_param(
            "sssss",
            $envelope->event_id,
            $envelope->correlation_id,
            $envelope->event_type,
            $envelope->source_id,
            $payload
        );
        
        if (!$stmt->execute()) {
            error_log("[EventBus] Execute failed: " . $stmt->error);
        }
        
        $stmt->close();
    }
    
    /**
     * Log dropped events for compliance
     */
    private function logDroppedEvent(EventEnvelope $envelope, string $reason): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO dropped_events (event_id, event_type, reason, created_at) " .
            "VALUES (?, ?, ?, NOW())"
        );
        
        if ($stmt) {
            $stmt->bind_param("sss", $envelope->event_id, $envelope->event_type, $reason);
            $stmt->execute();
            $stmt->close();
        }
    }
    
    /**
     * Get all subscribers for an event type
     */
    public function getSubscribers(string $eventType): array
    {
        return $this->subscribers[$eventType] ?? [];
    }
    
    /**
     * Get current queue size
     */
    public function getQueueSize(): int
    {
        return count($this->eventQueue);
    }
    
    /**
     * Get metrics for monitoring
     */
    public function getMetrics(): array
    {
        return [
            'total_events_processed' => $this->eventCount,
            'total_events_dropped' => $this->droppedCount,
            'current_queue_size' => $this->getQueueSize(),
            'max_queue_size' => $this->maxQueueSize,
            'subscribers_count' => array_sum(array_map('count', $this->subscribers))
        ];
    }
}
