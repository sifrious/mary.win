# Arrays are copied when you assign them

In PHP, `$b = $a` gives `$b` its own array. Change `$b` and `$a` stays as it was.

## The copy

Take a look at these lines:

```php
$a = [1, 2, 3];
$b = $a;
$b[] = 4;
```

`$b[] = 4` adds an item to `$b` only. `count($a)` is still 3.

## Objects behave differently

Assigning an object copies a handle to the same object, so a change made through one variable shows through the other.

## Try it in tuitor

```
tuitor start demo-arrays-01
tuitor answer s1 "3"
tuitor check s1
```

## Sources

- PHP manual, Arrays: https://www.php.net/manual/en/language.types.array.php
