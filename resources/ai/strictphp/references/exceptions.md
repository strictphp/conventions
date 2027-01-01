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

The optional StrictPHP configuration checks for missing checked exceptions and overly broad throw declarations. It sets `implicitThrows` to false. PHPStan can miss failures when dependency declarations are incomplete. Verify third-party contracts and add tests for the original cause and the public exception type. Test deferred callbacks and generators when they execute.

See [PHPStan exception analysis](https://phpstan.org/blog/bring-your-exceptions-under-control) and [Jan Nedbal's presentation on checked exceptions](https://docs.google.com/presentation/d/17gfiWgCewU8F9bFXmKW2qXqvKbAF5cqIoFELfw8b0Cc/edit).
