<?php
/**
 * EventEnvelope - Event Envelope Pattern Implementation
 * 
 * Wraps every event with metadata: event_id (UUID), correlation_id, schema_version,
 * source_id, timestamp, event_type, and payload.
 * This ensures events can be tracked, versioned, and routed without opening the payload.
 */
class EventEnvelope
{
    public string $event_id;           // Unique ID for this event instance (UUID)
    public string $correlation_id;     // Groups related events (e.g., one vehicle's journey)
    public int $schema_version;        // Version of event format (starts at 1)
    public string $source_id;          // Which camera sent this event
    public string $timestamp;          // ISO 8601 date/time when event was created
    public string $event_type;         // Name of the event class
    public array $payload;             // The actual event data
    
    /**
     * Constructor for EventEnvelope
     * 
     * @param object $event The event object to wrap
     * @param string $source_id The camera/source ID
     * @param string $correlation_id Optional correlation ID for grouping related events
     * @param int $schema_version The schema version of the event format
     */
    public function __construct(
        object $event,
        string $source_id,
        string $correlation_id = null,
        int $schema_version = 1
    ) {
        $this->event_id = $this->generateUUID();
        $this->correlation_id = $correlation_id ?? $this->event_id;
        $this->schema_version = $schema_version;
        $this->source_id = $source_id;
        $this->timestamp = date('c'); // ISO 8601 format
        $this->event_type = get_class($event);
        $this->payload = $this->serializeEvent($event);
    }
    
    /**
     * Generate a UUID v4 identifier
     */
    private function generateUUID(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
    
    /**
     * Serialize event object to array
     */
    private function serializeEvent(object $event): array
    {
        return json_decode(json_encode($event), true);
    }
    
    /**
     * Get envelope as array for JSON serialization
     */
    public function toArray(): array
    {
        return [
            'event_id' => $this->event_id,
            'correlation_id' => $this->correlation_id,
            'schema_version' => $this->schema_version,
            'source_id' => $this->source_id,
            'timestamp' => $this->timestamp,
            'event_type' => $this->event_type,
            'payload' => $this->payload
        ];
    }
    
    /**
     * Convert to JSON for storage or transmission
     */
    public function toJSON(): string
    {
        return json_encode($this->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
