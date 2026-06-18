# UML Diagram

```mermaid
classDiagram
    EventBus <|-- BaseEventSubscriber
    EventBus : +publish(event)
    EventBus : +subscribe(subscriber)

    class EventEnvelope {
        +eventType
        +timestamp
        +source
        +metadata
    }

    class Events {
        +SpeedEvent
        +AccidentEvent
        +CongestionEvent
        +ViolationEvent
    }

    class IEventSubscriber {
        <<interface>>
        +handle(EventEnvelope envelope)
    }

    class Services {
        +AlertService
        +LoggingService
        +DashboardService
        +ReportingService
    }

    EventBus --> IEventSubscriber
    IEventSubscriber <|.. Services
    Services --> EventEnvelope
    Services --> Events
```

This diagram shows the event bus at the center, with subscriber services consuming wrapped events.
