---
name: strictphp
description: Apply shared StrictPHP principles when creating, changing, or reviewing PHP code.
---

# StrictPHP implementation

Read the target project's applicable `AGENTS.md` and `CONTRIBUTING.md`. Apply their short shared rules, then use the guidance below for the implementation. Framework and package skills add their specific conventions.

## Types and transport

Declare input and output types. Use typed DTOs for data passed across application boundaries. Preserve the distinction between application data and protocol data: HTTP payloads, serialized Options, and parsed external responses may use arrays and external field names. Convert at the boundary instead of passing wire-format arrays throughout the application.

## Collaborators and APIs

Inject collaborators through constructors. Data objects still receive caller-supplied values; do not convert their constructors into service injection points. Let a framework skill define supported lifecycle injection when a framework constructs the object.

Before using a library or framework API, inspect the version installed in the target project. Check signatures, namespaces, named arguments, and construction requirements against that source.

## PHPDoc and comments

Use the class PHPDoc to describe the class's responsibility and where it fits in the caller's workflow. Keep this description current when the class's role changes. Focus on what a caller needs to know beyond the class name and method signatures.

```php
/**
 * Calculate the shipping cost for an order.
 *
 * Use before checkout to show the customer the cost for their delivery address.
 */
```

Add a short comment before a condition when the code does not show why it is needed. For error codes, name the errors and explain why the application handles them differently. For thresholds, explain what sets the limit. Leave self-explanatory checks without comments.

In this example, the caller can show a validation error for two specific constraint violations. See the [SQLSTATE code meanings](https://www.postgresql.org/docs/18/errcodes-appendix.html).

```php
// Show a validation error for SQLSTATE 23000 (integrity constraint violation)
// or 23503 (foreign key violation). Let other database errors reach the error handler.
if (! in_array($queryException->getCode(), ['23000', '23503'], true)) {
    throw $queryException;
}
```

## Exceptions

Read the [checked exception guide](references/exceptions.md) when changing failure handling. Check the project's PHPStan settings and exception hierarchy first. Keep the optional analysis settings under project control.

## Validation

Use the project's existing Composer scripts and test runner. Apply Rector transformations before ECS formatting, then run PHPStan and relevant tests. Review transformations for behavior changes. Preserve the observable behavior of existing code during convention adoption.

Keep formatting rules in ECS and code transformations in Rector. Do not repeat formatter settings in agent instructions. Report failed or blocked checks rather than treating configuration installation as successful adoption.
