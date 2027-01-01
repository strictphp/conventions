# Checked exceptions

Use this guide to decide which failures callers can handle. PHPStan checks the contract during analysis. PHP does not enforce it at runtime.

## Choose a failure contract

- Model an expected outcome as a return value when it belongs to the normal result.
- Give recoverable failures specific final classes under a project-owned abstract runtime exception. Name each class for the failure a caller can handle.
- Use a logic exception for a broken invariant. Explain what the developer must correct. If a previous check makes an expected failure impossible, keep its original cause when converting it to a logic error.

## Translate failures at the boundary

Catch specific dependency exceptions where the application can explain their meaning. Keep the cause in the previous exception. Avoid catching all exceptions or throwables. A broad catch can hide a programming error.

```php
abstract class RecoverableException extends \RuntimeException {}
final class InvoiceDeliveryFailed extends RecoverableException {}
final class MailTransportFailure extends \RuntimeException {}
final class Invoice {}

interface Mailer
{
    /** @throws MailTransportFailure */
    public function send(Invoice $invoice): void;
}

/** @throws InvoiceDeliveryFailed */
function deliverInvoice(Mailer $mailer, Invoice $invoice): void
{
    try {
        $mailer->send($invoice);
    } catch (MailTransportFailure $error) {
        throw new InvoiceDeliveryFailed('Could not send the invoice.', previous: $error);
    }
}
```

Declare each checked failure that can escape a method in a separate `@throws` tag. Use the concrete class so callers know which recovery action to take. Handle expected failures at the application boundary, such as a controller or command. Keep sensitive data out of messages and logs.

## Verify the contract

The optional StrictPHP configuration checks for missing and redundant declarations. PHPStan can accept `@throws \Exception` when the method only throws `InvoiceDeliveryFailed`. Check the specificity of each type during review.

The preset preserves the project setting for implicit throws. With an explicit `implicitThrows: false`, PHPStan can treat a call without a declared exception as safe. If you see `catch.neverThrown`, check the installed dependency and its contract before deleting the catch. If the failure can occur, keep the handler. Correct the declaration in code you own or add a PHPStan stub for the dependency. For a single verified call, you can put `/** @throws MailTransportFailure */` directly above the call.

Test the public exception type and the original cause. Test deferred callbacks and generators when they execute.

See [PHPStan exception analysis](https://phpstan.org/blog/bring-your-exceptions-under-control) and [Jan Nedbal's presentation on checked exceptions](https://docs.google.com/presentation/d/17gfiWgCewU8F9bFXmKW2qXqvKbAF5cqIoFELfw8b0Cc/edit).
