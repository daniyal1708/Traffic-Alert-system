<?php
/**
 * IEventSubscriber - Observer Pattern Interface
 * 
 * Every subscriber must implement this interface. This ensures loose coupling
 * between the EventBus and concrete subscriber implementations.
 * The bus never knows about AlertService, LoggingService, etc. directly;
 * it only knows about IEventSubscriber implementations.
 */
interface IEventSubscriber
{
    /**
     * Handle an event envelope
     * 
     * @param EventEnvelope $envelope The wrapped event with metadata
     * @return bool True if event was processed successfully, false otherwise
     */
    public function handleEvent(EventEnvelope $envelope): bool;
    
    /**
     * Get the event type this subscriber is interested in
     * 
     * @return string The event class name to filter on
     */
    public function getEventType(): string;
    
    /**
     * Get a unique identifier for this subscriber instance
     * Used for deduplication and logging
     */
    public function getSubscriberId(): string;
    
    /**
     * Check if this subscriber has already processed an event
     * Required for Idempotent Receiver Pattern
     * 
     * @param string $event_id The event ID to check
     * @return bool True if already processed, false if new
     */
    public function hasProcessed(string $event_id): bool;
    
    /**
     * Mark an event as processed
     * Required for Idempotent Receiver Pattern
     * 
     * @param string $event_id The event ID to mark
     */
    public function markAsProcessed(string $event_id): void;
}
