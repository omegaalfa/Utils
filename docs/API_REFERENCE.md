# Public API Reference

[English](API_REFERENCE.md) | [Português (Brasil)](pt-BR/API_REFERENCE.md)

Index of the 40 classes/interfaces, 195 declared public methods and 13 helpers in the current source. Full signatures, parameters, returns, failures, public properties and runnable examples live in the canonical guides below, avoiding duplicate contract descriptions.

<a id="static-getarray-array-stringint-key-mixed-default--null-mixed"></a>
<a id="static-hasarray-array-stringint-key-bool"></a>
<a id="static-setarray-array-stringint-key-mixed-value-array"></a>
<a id="static-forgetarray-array-stringint-keys-array"></a>
<a id="static-pluckarray-array-stringint-key-mixed-default--null-array"></a>
<a id="static-groupbyarray-array-callablestringint-by-array"></a>
<a id="static-onlyarray-array-array-keys-array"></a>
<a id="static-dotarray-array-array"></a>
<a id="static-undotarray-array-array"></a>
<a id="static-firstarray-array-callable-callback--null-mixed-default--null-mixed"></a>
<a id="static-lastarray-array-callable-callback--null-mixed-default--null-mixed"></a>
<a id="__constructstring-name--console-string-version--100"></a>
<a id="commandstring-name-string-description-callable-handler-omegaalfautilscliapplication"></a>
<a id="runarray-argv--null-omegaalfautilsclioutput-output--null-int"></a>
<a id="__constructarray-tokens"></a>
<a id="argumentint-index-string-default--null-string"></a>
<a id="arguments-array"></a>
<a id="optionstring-name-stringboolnull-default--null-stringboolnull"></a>
<a id="hasoptionstring-name-bool"></a>
<a id="options-array"></a>
<a id="__constructmixed-stdout--null-mixed-stderr--null-mixed-stdin--null-bool-colors--null"></a>
<a id="writestring-text-void"></a>
<a id="writelnstring-text---void"></a>
<a id="errorstring-text-void"></a>
<a id="successstring-text-void"></a>
<a id="stylestring-text-string-color-string"></a>
<a id="askstring-question-string-default--null-string"></a>
<a id="tablearray-headers-array-rows-void"></a>
<a id="__constructomegaalfautilsclioutput-output-int-max-int-width--30"></a>
<a id="start-void"></a>
<a id="advanceint-step--1-void"></a>
<a id="finish-void"></a>
<a id="current-int"></a>
<a id="now-datetimeimmutable"></a>
<a id="__constructdatetimeimmutable-instant"></a>
<a id="now-datetimeimmutable-1"></a>
<a id="__constructomegaalfautilsclockclock-clock-dateinterval-offset"></a>
<a id="now-datetimeimmutable-2"></a>
<a id="now-datetimeimmutable-3"></a>
<a id="static-dumpmixed-values-void"></a>
<a id="static-ssmixed-values-void"></a>
<a id="static-ddmixed-values-never"></a>
<a id="static-fromarrayarray-data-static"></a>
<a id="toarray-array"></a>
<a id="witharray-changes-static"></a>
<a id="jsonserialize-array"></a>
<a id="static-loadstring-path--null-bool-required--false-bool-overwrite--false-bool-strictpermissions--false-void"></a>
<a id="static-hasstring-key-bool"></a>
<a id="static-getstring-key-string-default--null-string"></a>
<a id="static-requirestring-key-string"></a>
<a id="static-getintstring-key-int-default--null-int"></a>
<a id="static-getboolstring-key-bool-default--null-bool"></a>
<a id="__constructstring-root--null"></a>
<a id="getroot-string"></a>
<a id="existsstring-path-bool"></a>
<a id="readstring-path-string"></a>
<a id="writestring-path-string-contents-int-permissions--420-bool-atomic--true-void"></a>
<a id="createdirectorystring-path-int-permissions--493-bool-recursive--true-void"></a>
<a id="copystring-source-string-destination-bool-overwrite--false-void"></a>
<a id="movestring-source-string-destination-bool-overwrite--false-void"></a>
<a id="deletestring-path-void"></a>
<a id="filesstring-directory---bool-recursive--false-array"></a>
<a id="findstring-pattern-array-filters--array---array"></a>
<a id="deleterecursivestring-path-bool-force--false-bool"></a>
<a id="sizestring-path-int"></a>
<a id="lastmodifiedstring-path-int"></a>
<a id="permissionsstring-path-int"></a>
<a id="changepermissionsstring-path-int-permissions-void"></a>
<a id="streamstring-path-string-mode--rb-omegaalfautilsstreamstream"></a>
<a id="iteratestring-directory---bool-recursive--false-generator"></a>
<a id="finditeratorstring-pattern-array-filters---generator"></a>
<a id="static-passwordhashstring-password-string-algorithm--omegaalfautilshasherpassword_default-array-options--array---string"></a>
<a id="static-passwordverifystring-password-string-hash-bool"></a>
<a id="static-passwordneedsrehashstring-hash-string-algorithm--omegaalfautilshasherpassword_default-array-options--array---bool"></a>
<a id="static-hmacstring-payload-string-key-string-algorithm--sha256-bool-raw--false-string"></a>
<a id="static-hmacverifystring-payload-string-key-string-signature-string-algorithm--sha256-bool-raw--false-bool"></a>
<a id="static-equalsstring-known-string-given-bool"></a>
<a id="static-transliteratestring-value-string"></a>
<a id="static-generateint-timestampmilliseconds--null-string"></a>
<a id="static-isvalidstring-ulid-bool"></a>
<a id="static-timestampstring-ulid-int"></a>
<a id="static-v7int-timestampmilliseconds--null-string"></a>
<a id="static-isvalidstring-uuid-bool"></a>
<a id="static-timestampstring-uuid-int"></a>
<a id="static-encodemixed-value-int-flags--0-string"></a>
<a id="static-decodestring-json-bool-associative--true-mixed"></a>
<a id="static-isvalidstring-json-bool"></a>
<a id="static-proxyobjectstring-class-closure-factory-int-options--0-object"></a>
<a id="static-ghostobjectstring-class-closure-initializer-int-options--0-object"></a>
<a id="__constructstring-name-string-path"></a>
<a id="__destruct"></a>
<a id="acquirebool-blocking--false-bool"></a>
<a id="release-void"></a>
<a id="isacquired-bool"></a>
<a id="__constructstring-directory--null"></a>
<a id="createstring-name-omegaalfautilslocklockinterface"></a>
<a id="getdirectory-string"></a>
<a id="acquirebool-blocking--false-bool-1"></a>
<a id="release-void-1"></a>
<a id="isacquired-bool-1"></a>
<a id="static-runarray-command-float-timeoutseconds--600-string-workingdirectory--null-int-maxoutputbytes--null-omegaalfautilsprocessprocessresult"></a>
<a id="__constructarray-command-string-stdout-string-stderr-int-exitcode"></a>
<a id="command-array"></a>
<a id="ok-bool"></a>
<a id="successful-bool"></a>
<a id="exitcode-int"></a>
<a id="stdout-string"></a>
<a id="stderr-string"></a>
<a id="__constructstring-name-int-durationnanoseconds-int-memorydeltabytes"></a>
<a id="durationmilliseconds-float"></a>
<a id="__constructstring-name-int-calls-int-totaldurationnanoseconds-int-minimumdurationnanoseconds-int-maximumdurationnanoseconds-int-totalmemorydeltabytes"></a>
<a id="totaldurationmilliseconds-float"></a>
<a id="averagedurationnanoseconds-float"></a>
<a id="averagedurationmilliseconds-float"></a>
<a id="startstring-name-void"></a>
<a id="stopstring-name-omegaalfautilsprofilermeasurement"></a>
<a id="measurestring-name-callable-operation-mixed"></a>
<a id="isactivestring-name-bool"></a>
<a id="getstring-name-omegaalfautilsprofilerprofileentry"></a>
<a id="all-array"></a>
<a id="slowestint-limit--10-array"></a>
<a id="reset-void"></a>
<a id="__constructstring-directory-int-maxattempts--60-int-decayseconds--60"></a>
<a id="attemptstring-key-callable-callback--null-bool"></a>
<a id="toomanyattemptsstring-key-int-maxattempts-int-decayseconds-bool"></a>
<a id="remainingstring-key-int"></a>
<a id="resetstring-key-void"></a>
<a id="static-attemptcallable-operation-int-attempts--3-int-delaymilliseconds--0-float-multiplier--20-bool-jitter--false-array-retryon--array--0--throwable--callable-shouldretry--null-callable-onfailure--null-int-maxdelaymilliseconds--60000-callable-sleeper--null-mixed"></a>
<a id="__constructstring-path-string-relativepath"></a>
<a id="name-string"></a>
<a id="hassameidentitystring-path-bool"></a>
<a id="__constructomegaalfautilsscriptrunnerscript-script-string-stdout-string-stderr-int-exitcode"></a>
<a id="__constructarray-alloweddirectories-string-phpbinary--omegaalfautilsscriptrunnerphp_binary"></a>
<a id="executeomegaalfautilsscriptrunnerscript-script-omegaalfautilsscriptrunnerscriptexecutionresult"></a>
<a id="__constructarray-directories"></a>
<a id="roots-array"></a>
<a id="entriesstring-directory-array"></a>
<a id="hasscripts-bool"></a>
<a id="alloweddirectories-array"></a>
<a id="__constructarray-directories-string-phpbinary--omegaalfautilsscriptrunnerphp_binary-omegaalfautilsscriptrunnerterminal-terminal--null"></a>
<a id="run-void"></a>
<a id="__constructmixed-input--null-mixed-output--null-mixed-error--null"></a>
<a id="clear-void"></a>
<a id="titlestring-title-void"></a>
<a id="writestring-text-void-1"></a>
<a id="writelnstring-text---void-1"></a>
<a id="errorstring-text-void-1"></a>
<a id="read-string"></a>
<a id="__constructomegaalfautilsscriptrunnerterminal-terminal"></a>
<a id="choosestring-title-array-items-string-zerolabel-int"></a>
<a id="__constructbool-autostart--true-array-cookieoptions--array--"></a>
<a id="static-instance-omegaalfautilssessionsession"></a>
<a id="startarray-cookieoptions--array---void"></a>
<a id="regeneratebool-deleteoldsession--true-void"></a>
<a id="setstring-key-mixed-value-void"></a>
<a id="getstring-key-mixed-default--null-mixed"></a>
<a id="hasstring-key-bool"></a>
<a id="deletestring-key-void"></a>
<a id="pullstring-key-mixed-default--null-mixed"></a>
<a id="clear-void-1"></a>
<a id="getall-array"></a>
<a id="all-array-1"></a>
<a id="close-void"></a>
<a id="destroy-void"></a>
<a id="static-containsstring-haystack-string-needle-bool"></a>
<a id="static-startswithstring-haystack-string-needle-bool"></a>
<a id="static-endswithstring-haystack-string-needle-bool"></a>
<a id="static-slugifystring-text-string-divider----string"></a>
<a id="static-truncatestring-text-int-length-string-append---string"></a>
<a id="static-randomint-length--16-string"></a>
<a id="static-maskstring-string-string-character-int-index-int-length--null-string"></a>
<a id="static-maskutf8string-string-string-character-int-index-int-length--null-string"></a>
<a id="__constructmixed-resource--phptemp-string-mode--rb"></a>
<a id="__destruct-1"></a>
<a id="__tostring-string"></a>
<a id="attachmixed-resource-string-mode--rb-void"></a>
<a id="getresource"></a>
<a id="detach"></a>
<a id="close-void-1"></a>
<a id="getsize-int"></a>
<a id="tell-int"></a>
<a id="eof-bool"></a>
<a id="isseekable-bool"></a>
<a id="seekint-offset-int-whence--omegaalfautilsstreamseek_set-void"></a>
<a id="rewind-void"></a>
<a id="iswritable-bool"></a>
<a id="writestring-data-int"></a>
<a id="copytoomegaalfautilsstreamstream-out-int-buffersize--8192-int"></a>
<a id="isreadable-bool"></a>
<a id="readint-length-string"></a>
<a id="getcontents-string"></a>
<a id="getmetadatastring-key--null-mixed"></a>
<a id="linesbool-rewind--true-generator"></a>
<a id="csvrowsstring-separator---string-enclosure---string-escape---bool-rewind--true-generator"></a>
<a id="countlines-int"></a>
<a id="opt-in-global-helpers"></a>

## Omegaalfa\Utils\Arr\Arr

[Complete reference](../src/Arr/README.md#arr).

- [`get()`](../src/Arr/README.md#arr-get)
- [`has()`](../src/Arr/README.md#arr-has)
- [`set()`](../src/Arr/README.md#arr-set)
- [`forget()`](../src/Arr/README.md#arr-forget)
- [`pluck()`](../src/Arr/README.md#arr-pluck)
- [`groupBy()`](../src/Arr/README.md#arr-groupby)
- [`only()`](../src/Arr/README.md#arr-only)
- [`dot()`](../src/Arr/README.md#arr-dot)
- [`undot()`](../src/Arr/README.md#arr-undot)
- [`first()`](../src/Arr/README.md#arr-first)
- [`last()`](../src/Arr/README.md#arr-last)

## Omegaalfa\Utils\Cli\Application

[Complete reference](../src/Cli/README.md#application).

- [`__construct()`](../src/Cli/README.md#application-__construct)
- [`command()`](../src/Cli/README.md#application-command)
- [`run()`](../src/Cli/README.md#application-run)

## Omegaalfa\Utils\Cli\Input

[Complete reference](../src/Cli/README.md#input).

- [`__construct()`](../src/Cli/README.md#input-__construct)
- [`argument()`](../src/Cli/README.md#input-argument)
- [`arguments()`](../src/Cli/README.md#input-arguments)
- [`option()`](../src/Cli/README.md#input-option)
- [`hasOption()`](../src/Cli/README.md#input-hasoption)
- [`options()`](../src/Cli/README.md#input-options)

## Omegaalfa\Utils\Cli\Output

[Complete reference](../src/Cli/README.md#output).

- [`__construct()`](../src/Cli/README.md#output-__construct)
- [`write()`](../src/Cli/README.md#output-write)
- [`writeln()`](../src/Cli/README.md#output-writeln)
- [`error()`](../src/Cli/README.md#output-error)
- [`success()`](../src/Cli/README.md#output-success)
- [`style()`](../src/Cli/README.md#output-style)
- [`ask()`](../src/Cli/README.md#output-ask)
- [`table()`](../src/Cli/README.md#output-table)

## Omegaalfa\Utils\Cli\ProgressBar

[Complete reference](../src/Cli/README.md#progressbar).

- [`__construct()`](../src/Cli/README.md#progressbar-__construct)
- [`start()`](../src/Cli/README.md#progressbar-start)
- [`advance()`](../src/Cli/README.md#progressbar-advance)
- [`finish()`](../src/Cli/README.md#progressbar-finish)
- [`current()`](../src/Cli/README.md#progressbar-current)

## Omegaalfa\Utils\Clock\Clock

[Complete reference](../src/Clock/README.md#clock).

- [`now()`](../src/Clock/README.md#clock-now)

## Omegaalfa\Utils\Clock\FrozenClock

[Complete reference](../src/Clock/README.md#frozenclock).

- [`__construct()`](../src/Clock/README.md#frozenclock-__construct)
- [`now()`](../src/Clock/README.md#frozenclock-now)

## Omegaalfa\Utils\Clock\OffsetClock

[Complete reference](../src/Clock/README.md#offsetclock).

- [`__construct()`](../src/Clock/README.md#offsetclock-__construct)
- [`now()`](../src/Clock/README.md#offsetclock-now)

## Omegaalfa\Utils\Clock\SystemClock

[Complete reference](../src/Clock/README.md#systemclock).

- [`now()`](../src/Clock/README.md#systemclock-now)

## Omegaalfa\Utils\Debug\Debug

[Complete reference](../src/Debug/README.md#debug).

- [`dump()`](../src/Debug/README.md#debug-dump)
- [`ss()`](../src/Debug/README.md#debug-ss)
- [`dd()`](../src/Debug/README.md#debug-dd)

## Omegaalfa\Utils\Dto\DataTransferObject

[Complete reference](../src/Dto/README.md#datatransferobject).

- [`fromArray()`](../src/Dto/README.md#datatransferobject-fromarray)
- [`toArray()`](../src/Dto/README.md#datatransferobject-toarray)
- [`with()`](../src/Dto/README.md#datatransferobject-with)
- [`jsonSerialize()`](../src/Dto/README.md#datatransferobject-jsonserialize)

## Omegaalfa\Utils\EnvLoader\EnvLoader

[Complete reference](../src/EnvLoader/README.md#envloader).

- [`load()`](../src/EnvLoader/README.md#envloader-load)
- [`has()`](../src/EnvLoader/README.md#envloader-has)
- [`get()`](../src/EnvLoader/README.md#envloader-get)
- [`require()`](../src/EnvLoader/README.md#envloader-require)
- [`getInt()`](../src/EnvLoader/README.md#envloader-getint)
- [`getBool()`](../src/EnvLoader/README.md#envloader-getbool)

## Omegaalfa\Utils\Filesystem\Filesystem

[Complete reference](../src/Filesystem/README.md#filesystem).

- [`__construct()`](../src/Filesystem/README.md#filesystem-__construct)
- [`getRoot()`](../src/Filesystem/README.md#filesystem-getroot)
- [`exists()`](../src/Filesystem/README.md#filesystem-exists)
- [`read()`](../src/Filesystem/README.md#filesystem-read)
- [`write()`](../src/Filesystem/README.md#filesystem-write)
- [`createDirectory()`](../src/Filesystem/README.md#filesystem-createdirectory)
- [`copy()`](../src/Filesystem/README.md#filesystem-copy)
- [`move()`](../src/Filesystem/README.md#filesystem-move)
- [`delete()`](../src/Filesystem/README.md#filesystem-delete)
- [`files()`](../src/Filesystem/README.md#filesystem-files)
- [`iterate()`](../src/Filesystem/README.md#filesystem-iterate)
- [`find()`](../src/Filesystem/README.md#filesystem-find)
- [`findIterator()`](../src/Filesystem/README.md#filesystem-finditerator)
- [`deleteRecursive()`](../src/Filesystem/README.md#filesystem-deleterecursive)
- [`size()`](../src/Filesystem/README.md#filesystem-size)
- [`lastModified()`](../src/Filesystem/README.md#filesystem-lastmodified)
- [`permissions()`](../src/Filesystem/README.md#filesystem-permissions)
- [`changePermissions()`](../src/Filesystem/README.md#filesystem-changepermissions)
- [`stream()`](../src/Filesystem/README.md#filesystem-stream)

## Omegaalfa\Utils\Hasher\Hasher

[Complete reference](../src/Hasher/README.md#hasher).

- [`passwordHash()`](../src/Hasher/README.md#hasher-passwordhash)
- [`passwordVerify()`](../src/Hasher/README.md#hasher-passwordverify)
- [`passwordNeedsRehash()`](../src/Hasher/README.md#hasher-passwordneedsrehash)
- [`hmac()`](../src/Hasher/README.md#hasher-hmac)
- [`hmacVerify()`](../src/Hasher/README.md#hasher-hmacverify)
- [`equals()`](../src/Hasher/README.md#hasher-equals)

## Omegaalfa\Utils\Helpers\LatinText

[Complete reference](../src/Helpers/README.md#latintext).

- [`transliterate()`](../src/Helpers/README.md#latintext-transliterate)

## Omegaalfa\Utils\Identifier\Ulid

[Complete reference](../src/Identifier/README.md#ulid).

- [`generate()`](../src/Identifier/README.md#ulid-generate)
- [`isValid()`](../src/Identifier/README.md#ulid-isvalid)
- [`timestamp()`](../src/Identifier/README.md#ulid-timestamp)

## Omegaalfa\Utils\Identifier\Uuid

[Complete reference](../src/Identifier/README.md#uuid).

- [`v7()`](../src/Identifier/README.md#uuid-v7)
- [`isValid()`](../src/Identifier/README.md#uuid-isvalid)
- [`timestamp()`](../src/Identifier/README.md#uuid-timestamp)

## Omegaalfa\Utils\Json\Json

[Complete reference](../src/Json/README.md#json).

- [`encode()`](../src/Json/README.md#json-encode)
- [`decode()`](../src/Json/README.md#json-decode)
- [`isValid()`](../src/Json/README.md#json-isvalid)

## Omegaalfa\Utils\LazyObject\LazyObject

[Complete reference](../src/LazyObject/README.md#lazyobject).

- [`proxy()`](../src/LazyObject/README.md#lazyobject-proxy)
- [`ghost()`](../src/LazyObject/README.md#lazyobject-ghost)

## Omegaalfa\Utils\Lock\FileLock

[Complete reference](../src/Lock/README.md#filelock).

- [`__construct()`](../src/Lock/README.md#filelock-__construct)
- [`__destruct()`](../src/Lock/README.md#filelock-__destruct)
- [`acquire()`](../src/Lock/README.md#filelock-acquire)
- [`release()`](../src/Lock/README.md#filelock-release)
- [`isAcquired()`](../src/Lock/README.md#filelock-isacquired)

## Omegaalfa\Utils\Lock\LockFactory

[Complete reference](../src/Lock/README.md#lockfactory).

- [`__construct()`](../src/Lock/README.md#lockfactory-__construct)
- [`create()`](../src/Lock/README.md#lockfactory-create)
- [`getDirectory()`](../src/Lock/README.md#lockfactory-getdirectory)

## Omegaalfa\Utils\Lock\LockInterface

[Complete reference](../src/Lock/README.md#lockinterface).

- [`acquire()`](../src/Lock/README.md#lockinterface-acquire)
- [`release()`](../src/Lock/README.md#lockinterface-release)
- [`isAcquired()`](../src/Lock/README.md#lockinterface-isacquired)

## Omegaalfa\Utils\Process\Process

[Complete reference](../src/Process/README.md#process).

- [`run()`](../src/Process/README.md#process-run)

## Omegaalfa\Utils\Process\ProcessResult

[Complete reference](../src/Process/README.md#processresult).

- [`__construct()`](../src/Process/README.md#processresult-__construct)
- [`command()`](../src/Process/README.md#processresult-command)
- [`ok()`](../src/Process/README.md#processresult-ok)
- [`successful()`](../src/Process/README.md#processresult-successful)
- [`exitCode()`](../src/Process/README.md#processresult-exitcode)
- [`stdout()`](../src/Process/README.md#processresult-stdout)
- [`stderr()`](../src/Process/README.md#processresult-stderr)

## Omegaalfa\Utils\Process\ProcessTimedOutException

[Complete reference](../src/Process/README.md#processtimedoutexception).

Inherits the native RuntimeException API; see the module guide.

## Omegaalfa\Utils\Profiler\Measurement

[Complete reference](../src/Profiler/README.md#measurement).

- [`__construct()`](../src/Profiler/README.md#measurement-__construct)
- [`durationMilliseconds()`](../src/Profiler/README.md#measurement-durationmilliseconds)

Public fields: `$name`, `$durationNanoseconds`, `$memoryDeltaBytes`.

## Omegaalfa\Utils\Profiler\ProfileEntry

[Complete reference](../src/Profiler/README.md#profileentry).

- [`__construct()`](../src/Profiler/README.md#profileentry-__construct)
- [`totalDurationMilliseconds()`](../src/Profiler/README.md#profileentry-totaldurationmilliseconds)
- [`averageDurationNanoseconds()`](../src/Profiler/README.md#profileentry-averagedurationnanoseconds)
- [`averageDurationMilliseconds()`](../src/Profiler/README.md#profileentry-averagedurationmilliseconds)

Public fields: `$name`, `$calls`, `$totalDurationNanoseconds`, `$minimumDurationNanoseconds`, `$maximumDurationNanoseconds`, `$totalMemoryDeltaBytes`.

## Omegaalfa\Utils\Profiler\Profiler

[Complete reference](../src/Profiler/README.md#profiler).

- [`start()`](../src/Profiler/README.md#profiler-start)
- [`stop()`](../src/Profiler/README.md#profiler-stop)
- [`measure()`](../src/Profiler/README.md#profiler-measure)
- [`isActive()`](../src/Profiler/README.md#profiler-isactive)
- [`get()`](../src/Profiler/README.md#profiler-get)
- [`all()`](../src/Profiler/README.md#profiler-all)
- [`slowest()`](../src/Profiler/README.md#profiler-slowest)
- [`reset()`](../src/Profiler/README.md#profiler-reset)

## Omegaalfa\Utils\RateLimiter\FileRateLimiter

[Complete reference](../src/RateLimiter/README.md#fileratelimiter).

- [`__construct()`](../src/RateLimiter/README.md#fileratelimiter-__construct)
- [`attempt()`](../src/RateLimiter/README.md#fileratelimiter-attempt)
- [`tooManyAttempts()`](../src/RateLimiter/README.md#fileratelimiter-toomanyattempts)
- [`remaining()`](../src/RateLimiter/README.md#fileratelimiter-remaining)
- [`reset()`](../src/RateLimiter/README.md#fileratelimiter-reset)

## Omegaalfa\Utils\Retry\Retry

[Complete reference](../src/Retry/README.md#retry).

- [`attempt()`](../src/Retry/README.md#retry-attempt)

## Omegaalfa\Utils\ScriptRunner\Script

[Complete reference](../src/ScriptRunner/README.md#script).

- [`__construct()`](../src/ScriptRunner/README.md#script-__construct)
- [`name()`](../src/ScriptRunner/README.md#script-name)
- [`hasSameIdentity()`](../src/ScriptRunner/README.md#script-hassameidentity)

Public fields: `$path`, `$relativePath`.

## Omegaalfa\Utils\ScriptRunner\ScriptExecutionResult

[Complete reference](../src/ScriptRunner/README.md#scriptexecutionresult).

- [`__construct()`](../src/ScriptRunner/README.md#scriptexecutionresult-__construct)

Public fields: `$script`, `$stdout`, `$stderr`, `$exitCode`.

## Omegaalfa\Utils\ScriptRunner\ScriptExecutor

[Complete reference](../src/ScriptRunner/README.md#scriptexecutor).

- [`__construct()`](../src/ScriptRunner/README.md#scriptexecutor-__construct)
- [`execute()`](../src/ScriptRunner/README.md#scriptexecutor-execute)

## Omegaalfa\Utils\ScriptRunner\ScriptFinder

[Complete reference](../src/ScriptRunner/README.md#scriptfinder).

- [`__construct()`](../src/ScriptRunner/README.md#scriptfinder-__construct)
- [`roots()`](../src/ScriptRunner/README.md#scriptfinder-roots)
- [`entries()`](../src/ScriptRunner/README.md#scriptfinder-entries)
- [`hasScripts()`](../src/ScriptRunner/README.md#scriptfinder-hasscripts)
- [`allowedDirectories()`](../src/ScriptRunner/README.md#scriptfinder-alloweddirectories)

## Omegaalfa\Utils\ScriptRunner\ScriptRunner

[Complete reference](../src/ScriptRunner/README.md#scriptrunner).

- [`__construct()`](../src/ScriptRunner/README.md#scriptrunner-__construct)
- [`run()`](../src/ScriptRunner/README.md#scriptrunner-run)

## Omegaalfa\Utils\ScriptRunner\Terminal

[Complete reference](../src/ScriptRunner/README.md#terminal).

- [`__construct()`](../src/ScriptRunner/README.md#terminal-__construct)
- [`clear()`](../src/ScriptRunner/README.md#terminal-clear)
- [`title()`](../src/ScriptRunner/README.md#terminal-title)
- [`write()`](../src/ScriptRunner/README.md#terminal-write)
- [`writeln()`](../src/ScriptRunner/README.md#terminal-writeln)
- [`error()`](../src/ScriptRunner/README.md#terminal-error)
- [`read()`](../src/ScriptRunner/README.md#terminal-read)

## Omegaalfa\Utils\ScriptRunner\TerminalMenu

[Complete reference](../src/ScriptRunner/README.md#terminalmenu).

- [`__construct()`](../src/ScriptRunner/README.md#terminalmenu-__construct)
- [`choose()`](../src/ScriptRunner/README.md#terminalmenu-choose)

## Omegaalfa\Utils\Session\Session

[Complete reference](../src/Session/README.md#session).

- [`__construct()`](../src/Session/README.md#session-__construct)
- [`instance()`](../src/Session/README.md#session-instance)
- [`start()`](../src/Session/README.md#session-start)
- [`regenerate()`](../src/Session/README.md#session-regenerate)
- [`set()`](../src/Session/README.md#session-set)
- [`get()`](../src/Session/README.md#session-get)
- [`has()`](../src/Session/README.md#session-has)
- [`delete()`](../src/Session/README.md#session-delete)
- [`pull()`](../src/Session/README.md#session-pull)
- [`clear()`](../src/Session/README.md#session-clear)
- [`getAll()`](../src/Session/README.md#session-getall)
- [`all()`](../src/Session/README.md#session-all)
- [`close()`](../src/Session/README.md#session-close)
- [`destroy()`](../src/Session/README.md#session-destroy)

## Omegaalfa\Utils\Str\Str

[Complete reference](../src/Str/README.md#str).

- [`contains()`](../src/Str/README.md#str-contains)
- [`startsWith()`](../src/Str/README.md#str-startswith)
- [`endsWith()`](../src/Str/README.md#str-endswith)
- [`slugify()`](../src/Str/README.md#str-slugify)
- [`truncate()`](../src/Str/README.md#str-truncate)
- [`random()`](../src/Str/README.md#str-random)
- [`mask()`](../src/Str/README.md#str-mask)
- [`maskUtf8()`](../src/Str/README.md#str-maskutf8)

## Omegaalfa\Utils\Stream\Stream

[Complete reference](../src/Stream/README.md#stream).

- [`__construct()`](../src/Stream/README.md#stream-__construct)
- [`__destruct()`](../src/Stream/README.md#stream-__destruct)
- [`__toString()`](../src/Stream/README.md#stream-__tostring)
- [`attach()`](../src/Stream/README.md#stream-attach)
- [`getResource()`](../src/Stream/README.md#stream-getresource)
- [`detach()`](../src/Stream/README.md#stream-detach)
- [`close()`](../src/Stream/README.md#stream-close)
- [`getSize()`](../src/Stream/README.md#stream-getsize)
- [`tell()`](../src/Stream/README.md#stream-tell)
- [`eof()`](../src/Stream/README.md#stream-eof)
- [`isSeekable()`](../src/Stream/README.md#stream-isseekable)
- [`seek()`](../src/Stream/README.md#stream-seek)
- [`rewind()`](../src/Stream/README.md#stream-rewind)
- [`isWritable()`](../src/Stream/README.md#stream-iswritable)
- [`write()`](../src/Stream/README.md#stream-write)
- [`copyTo()`](../src/Stream/README.md#stream-copyto)
- [`isReadable()`](../src/Stream/README.md#stream-isreadable)
- [`read()`](../src/Stream/README.md#stream-read)
- [`getContents()`](../src/Stream/README.md#stream-getcontents)
- [`getMetadata()`](../src/Stream/README.md#stream-getmetadata)
- [`lines()`](../src/Stream/README.md#stream-lines)
- [`csvRows()`](../src/Stream/README.md#stream-csvrows)
- [`countLines()`](../src/Stream/README.md#stream-countlines)

## Opt-in global helpers

- [`removerAcentos()`](../src/Helpers/README.md#function-removeracentos)
- [`slugify()`](../src/Helpers/README.md#function-slugify)
- [`normalizarEspacos()`](../src/Helpers/README.md#function-normalizarespacos)
- [`filter_validate_int()`](../src/Helpers/README.md#function-filter_validate_int)
- [`filter_validate_float()`](../src/Helpers/README.md#function-filter_validate_float)
- [`filter_validate_email()`](../src/Helpers/README.md#function-filter_validate_email)
- [`filter_validate_sql()`](../src/Helpers/README.md#function-filter_validate_sql)
- [`timestamp()`](../src/Helpers/README.md#function-timestamp)
- [`arrayToJson()`](../src/Helpers/README.md#function-arraytojson)
- [`jsonToArray()`](../src/Helpers/README.md#function-jsontoarray)
- [`dump_debug()`](../src/Helpers/README.md#function-dump_debug)
- [`ss()`](../src/Helpers/README.md#function-ss)
- [`dd()`](../src/Helpers/README.md#function-dd)
