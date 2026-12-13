/*
 * Contribution:
 * individual: 0%
 * AI Assistance: 100%
 *
 * AI assistance to display
 * payment failure messages and provide a link for
 * customers to retry payment.
 */

<!DOCTYPE html>
<html>

<body style="text-align: center; padding: 50px; font-family: sans-serif; background: #fff8f8;">
    <h1 style="color: red;">Payment Failed ❌</h1>
    <p>Error: <?php echo htmlspecialchars($_GET['error'] ?? 'Unknown'); ?></p>
    <a href="payment.php"
        style="padding: 10px 20px; background: #641b32; color: white; text-decoration: none; border-radius: 5px;">Try
        Again</a>
</body>

</html>
