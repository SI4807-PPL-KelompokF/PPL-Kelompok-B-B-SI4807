"""Traceability helpers for Telyuji Laravel modules."""


def tags_for(fqcn):
    tags = []
    notes = {}
    if fqcn.startswith("App\\Http\\Controllers\\"):
        tags.append("CONTROLLERS")
        notes["CONTROLLERS"] = "HTTP request handler"
    elif fqcn.startswith("App\\Models\\"):
        tags.append("MODELS")
        notes["MODELS"] = "Eloquent domain model"
    elif fqcn.startswith("App\\Services\\"):
        tags.append("SERVICES")
        notes["SERVICES"] = "Application domain service"
    else:
        tags.append("SUPPORT")
        notes["SUPPORT"] = "Requests, middleware, notifications, or providers"
    return tags, notes
