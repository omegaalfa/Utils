[English](../../../../benchmarks/results/SUMMARY.md) | [Português (Brasil)](SUMMARY.md)

# Medianas entre rodadas

Serial: mediana ns / p95 ns / pico bytes. Concorrência: mediana ns / p95 ns / ops/s / pico máximo por worker bytes.

## PHP 8.4

| Caso / bytes | mediana | p95 | pico |
|---|---:|---:|---:|
| Arr.get 1024 | 510.0 | 630.0 | 496 |
| Str.contains 1024 | 80.0 | 120.0 | 0 |
| native.str_contains 1024 | 60.0 | 90.0 | 0 |
| Json.decode 1024 | 870.0 | 920.0 | 1688 |
| native.json_decode 1024 | 850.0 | 880.0 | 1688 |
| Filesystem.read 1024 | 13565.0 | 22470.0 | 12864 |
| native.file_get_contents 1024 | 7450.0 | 7510.0 | 12864 |
| Stream.copyTo 1024 | 20379.5 | 22320.0 | 21552 |
| Process.run 1024 | 20615599.5 | 20838138.0 | 13248 |
| RateLimiter.read 1024 | 4530.0 | 5290.0 | 1680 |
| EnvLoader.getInt 1024 | 460.0 | 650.0 | 216 |
| Identifier.uuid7 1024 | 1255.0 | 1690.0 | 216 |
| Arr.get 65536 | 520.0 | 610.0 | 496 |
| Str.contains 65536 | 530.0 | 570.0 | 0 |
| native.str_contains 65536 | 510.0 | 530.0 | 0 |
| Json.decode 65536 | 43470.0 | 45320.0 | 70040 |
| native.json_decode 65536 | 43450.0 | 53760.0 | 70040 |
| Filesystem.read 65536 | 17800.0 | 18200.0 | 78400 |
| native.file_get_contents 65536 | 11560.0 | 11750.0 | 78400 |
| Stream.copyTo 65536 | 53849.5 | 78339.0 | 33840 |
| Process.run 65536 | 20621988.0 | 20800991.0 | 13248 |
| RateLimiter.read 65536 | 3950.0 | 4600.0 | 1680 |
| EnvLoader.getInt 65536 | 565.0 | 690.0 | 216 |
| Identifier.uuid7 65536 | 1520.0 | 1920.0 | 216 |
| Arr.get 1048576 | 510.0 | 640.0 | 496 |
| Str.contains 1048576 | 8840.0 | 8930.0 | 0 |
| native.str_contains 1048576 | 8830.0 | 8860.0 | 0 |
| Json.decode 1048576 | 708397.0 | 882532.0 | 1053080 |
| native.json_decode 1048576 | 708554.0 | 896860.0 | 1053080 |
| Filesystem.read 1048576 | 86519.5 | 98030.0 | 1061440 |
| native.file_get_contents 1048576 | 80004.5 | 135368.0 | 1061440 |
| Stream.copyTo 1048576 | 569394.0 | 637714.0 | 33840 |
| Process.run 1048576 | 20618343.0 | 20774721.0 | 13248 |
| RateLimiter.read 1048576 | 4500.0 | 5050.0 | 1680 |
| EnvLoader.getInt 1048576 | 580.0 | 650.0 | 216 |
| Identifier.uuid7 1048576 | 1580.0 | 1800.0 | 216 |
| Arr.get 16777216 | 520.0 | 800.0 | 496 |
| Str.contains 16777216 | 160914.0 | 187619.0 | 0 |
| native.str_contains 16777216 | 186343.5 | 270278.0 | 0 |
| Json.decode 16777216 | 20322961.0 | 21682115.0 | 16781744 |
| native.json_decode 16777216 | 20192084.5 | 21871180.0 | 16781744 |
| Filesystem.read 16777216 | 8031189.5 | 9671981.0 | 16790104 |
| native.file_get_contents 16777216 | 7707982.0 | 8295402.0 | 16790104 |
| Stream.copyTo 16777216 | 9422350.0 | 10068756.0 | 33840 |
| Process.run 16777216 | 20618197.5 | 20753828.0 | 13248 |
| RateLimiter.read 16777216 | 4540.0 | 5039.0 | 1680 |
| EnvLoader.getInt 16777216 | 590.0 | 730.0 | 216 |
| Identifier.uuid7 16777216 | 1580.0 | 2030.0 | 216 |

| Caso / workers | mediana | p95 | ops/s | pico por worker |
|---|---:|---:|---:|---:|
| shared workers=1 | 73964.0 | 146139.0 | 12752.3 | 47688 |
| shared workers=2 | 342902.5 | 587263.0 | 5552.3 | 64072 |
| shared workers=4 | 1069596.0 | 1855414.0 | 3735.3 | 96840 |
| sharded workers=1 | 78599.0 | 124539.0 | 12897.1 | 47728 |
| sharded workers=2 | 74650.0 | 125069.0 | 25667.4 | 47728 |
| sharded workers=4 | 71949.0 | 122019.0 | 52259.7 | 47728 |
| limited workers=1 | 44800.0 | 64930.0 | 21761.6 | 30344 |
| limited workers=2 | 149988.5 | 191088.0 | 12855.9 | 30344 |
| limited workers=4 | 318173.0 | 389336.0 | 12277.3 | 30344 |
| query workers=1 | 60344.5 | 91040.0 | 15454.7 | 52128 |
| query workers=2 | 60460.0 | 85039.0 | 30042.1 | 52128 |
| query workers=4 | 60210.0 | 79219.0 | 60166.9 | 52128 |
| read workers=1 | 77439.5 | 109699.0 | 10441.4 | 1062256 |
| read workers=2 | 77224.5 | 108269.0 | 19643.2 | 1062256 |
| read workers=4 | 81159.5 | 99769.0 | 38933.7 | 1062256 |
| copy workers=1 | 543576.0 | 619285.0 | 1788.9 | 33464 |
| copy workers=2 | 545826.0 | 656514.0 | 3481.3 | 33464 |
| copy workers=4 | 541061.0 | 623885.0 | 7145.1 | 33464 |

## PHP 8.5

| Caso / bytes | mediana | p95 | pico |
|---|---:|---:|---:|
| Arr.get 1024 | 490.0 | 610.0 | 496 |
| Str.contains 1024 | 80.0 | 120.0 | 0 |
| native.str_contains 1024 | 60.0 | 80.0 | 0 |
| Json.decode 1024 | 870.0 | 900.0 | 1688 |
| native.json_decode 1024 | 860.0 | 900.0 | 1688 |
| Filesystem.read 1024 | 13689.5 | 20460.0 | 12864 |
| native.file_get_contents 1024 | 7500.0 | 7570.0 | 12864 |
| Stream.copyTo 1024 | 20485.0 | 21480.0 | 21552 |
| Process.run 1024 | 20613892.0 | 20714618.0 | 13248 |
| RateLimiter.read 1024 | 4550.0 | 5040.0 | 1680 |
| EnvLoader.getInt 1024 | 450.0 | 650.0 | 216 |
| Identifier.uuid7 1024 | 1260.0 | 1590.0 | 216 |
| Arr.get 65536 | 500.0 | 640.0 | 496 |
| Str.contains 65536 | 610.0 | 630.0 | 0 |
| native.str_contains 65536 | 600.0 | 610.0 | 0 |
| Json.decode 65536 | 43459.0 | 50850.0 | 70040 |
| native.json_decode 65536 | 43435.0 | 55040.0 | 70040 |
| Filesystem.read 65536 | 17809.5 | 18280.0 | 78400 |
| native.file_get_contents 65536 | 11530.0 | 13910.0 | 78400 |
| Stream.copyTo 65536 | 53374.0 | 72359.0 | 33840 |
| Process.run 65536 | 20607842.0 | 20670139.0 | 13248 |
| RateLimiter.read 65536 | 4590.0 | 5120.0 | 1680 |
| EnvLoader.getInt 65536 | 580.0 | 740.0 | 216 |
| Identifier.uuid7 65536 | 1655.0 | 2110.0 | 216 |
| Arr.get 1048576 | 485.0 | 730.0 | 496 |
| Str.contains 1048576 | 8775.0 | 8890.0 | 0 |
| native.str_contains 1048576 | 8765.0 | 8880.0 | 0 |
| Json.decode 1048576 | 708439.0 | 825153.0 | 1053080 |
| native.json_decode 1048576 | 708189.0 | 841903.0 | 1053080 |
| Filesystem.read 1048576 | 86869.5 | 113699.0 | 1061440 |
| native.file_get_contents 1048576 | 79909.5 | 93199.0 | 1061440 |
| Stream.copyTo 1048576 | 571605.0 | 612805.0 | 33840 |
| Process.run 1048576 | 20617682.0 | 20672914.0 | 13248 |
| RateLimiter.read 1048576 | 4415.0 | 4850.0 | 1680 |
| EnvLoader.getInt 1048576 | 450.0 | 600.0 | 216 |
| Identifier.uuid7 1048576 | 1245.0 | 1640.0 | 216 |
| Arr.get 16777216 | 490.0 | 730.0 | 496 |
| Str.contains 16777216 | 181143.5 | 230688.0 | 0 |
| native.str_contains 16777216 | 182483.0 | 225678.0 | 0 |
| Json.decode 16777216 | 20163384.0 | 21016705.0 | 16781744 |
| native.json_decode 16777216 | 20161157.5 | 20992696.0 | 16781744 |
| Filesystem.read 16777216 | 8005898.0 | 8439710.0 | 16790104 |
| native.file_get_contents 16777216 | 8076782.5 | 8304582.0 | 16790104 |
| Stream.copyTo 16777216 | 9160584.0 | 9802390.0 | 33840 |
| Process.run 16777216 | 20612574.0 | 20761418.0 | 13248 |
| RateLimiter.read 16777216 | 3580.0 | 4040.0 | 1680 |
| EnvLoader.getInt 16777216 | 460.0 | 530.0 | 216 |
| Identifier.uuid7 16777216 | 1295.0 | 1590.0 | 216 |

| Caso / workers | mediana | p95 | ops/s | pico por worker |
|---|---:|---:|---:|---:|
| shared workers=1 | 74504.0 | 124879.0 | 12913.5 | 47688 |
| shared workers=2 | 323687.5 | 525426.0 | 6113.1 | 64072 |
| shared workers=4 | 1055051.5 | 1817675.0 | 3742.1 | 96840 |
| sharded workers=1 | 76579.0 | 130399.0 | 12891.5 | 47728 |
| sharded workers=2 | 74844.5 | 123349.0 | 26070.3 | 47728 |
| sharded workers=4 | 74684.0 | 120079.0 | 50814.8 | 47728 |
| limited workers=1 | 44090.0 | 62440.0 | 22151.7 | 30344 |
| limited workers=2 | 149013.0 | 191669.0 | 12981.6 | 30344 |
| limited workers=4 | 311183.0 | 378447.0 | 12460.0 | 30344 |
| query workers=1 | 59459.5 | 86980.0 | 15736.9 | 52128 |
| query workers=2 | 59864.5 | 82329.0 | 30720.8 | 52128 |
| query workers=4 | 59219.0 | 86399.0 | 60289.1 | 52128 |
| read workers=1 | 80159.5 | 118479.0 | 9786.9 | 1062256 |
| read workers=2 | 80759.5 | 116219.0 | 18399.7 | 1062256 |
| read workers=4 | 82994.0 | 116229.0 | 35481.5 | 1062256 |
| copy workers=1 | 559780.5 | 739154.0 | 1717.2 | 33464 |
| copy workers=2 | 548595.5 | 683225.0 | 3473.0 | 33464 |
| copy workers=4 | 547255.5 | 681824.0 | 6873.6 | 33464 |

## PHP 8.6

| Caso / bytes | mediana | p95 | pico |
|---|---:|---:|---:|
| Arr.get 1024 | 460.0 | 600.0 | 512 |
| Str.contains 1024 | 70.0 | 110.0 | 0 |
| native.str_contains 1024 | 50.0 | 60.0 | 0 |
| Json.decode 1024 | 660.0 | 670.0 | 1688 |
| native.json_decode 1024 | 630.0 | 670.0 | 1688 |
| Filesystem.read 1024 | 11860.0 | 11990.0 | 12896 |
| native.file_get_contents 1024 | 7489.5 | 7540.0 | 12896 |
| Stream.copyTo 1024 | 19125.0 | 32920.0 | 21616 |
| Process.run 1024 | 20619603.0 | 20711440.0 | 13288 |
| RateLimiter.read 1024 | 3490.0 | 3930.0 | 1680 |
| EnvLoader.getInt 1024 | 430.0 | 580.0 | 216 |
| Identifier.uuid7 1024 | 1250.0 | 1560.0 | 240 |
| Arr.get 65536 | 460.0 | 560.0 | 512 |
| Str.contains 65536 | 530.0 | 560.0 | 0 |
| native.str_contains 65536 | 510.0 | 530.0 | 0 |
| Json.decode 65536 | 29340.0 | 30210.0 | 70040 |
| native.json_decode 65536 | 29320.0 | 29890.0 | 70040 |
| Filesystem.read 65536 | 16160.0 | 24810.0 | 78432 |
| native.file_get_contents 65536 | 11329.5 | 13050.0 | 78432 |
| Stream.copyTo 65536 | 50259.5 | 66889.0 | 33904 |
| Process.run 65536 | 20615269.5 | 20712543.0 | 13288 |
| RateLimiter.read 65536 | 4485.0 | 4870.0 | 1680 |
| EnvLoader.getInt 65536 | 540.0 | 610.0 | 216 |
| Identifier.uuid7 65536 | 1580.0 | 1830.0 | 240 |
| Arr.get 1048576 | 450.0 | 630.0 | 512 |
| Str.contains 1048576 | 8985.0 | 9090.0 | 0 |
| native.str_contains 1048576 | 8960.0 | 9390.0 | 0 |
| Json.decode 1048576 | 473376.5 | 540365.0 | 1053080 |
| native.json_decode 1048576 | 471936.0 | 502276.0 | 1053080 |
| Filesystem.read 1048576 | 86099.0 | 99779.0 | 1061472 |
| native.file_get_contents 1048576 | 80669.5 | 94689.0 | 1061472 |
| Stream.copyTo 1048576 | 550540.5 | 583995.0 | 33904 |
| Process.run 1048576 | 20623256.5 | 20735930.0 | 13288 |
| RateLimiter.read 1048576 | 3515.0 | 4020.0 | 1680 |
| EnvLoader.getInt 1048576 | 430.0 | 520.0 | 216 |
| Identifier.uuid7 1048576 | 1275.0 | 1520.0 | 240 |
| Arr.get 16777216 | 460.0 | 730.0 | 512 |
| Str.contains 16777216 | 169579.0 | 213638.0 | 0 |
| native.str_contains 16777216 | 168448.0 | 192729.0 | 0 |
| Json.decode 16777216 | 16148678.0 | 17310477.0 | 16781752 |
| native.json_decode 16777216 | 16828062.0 | 17875023.0 | 16781752 |
| Filesystem.read 16777216 | 8375946.5 | 8704308.0 | 16790144 |
| native.file_get_contents 16777216 | 8298888.0 | 8871707.0 | 16790144 |
| Stream.copyTo 16777216 | 9073505.5 | 9441552.0 | 33904 |
| Process.run 16777216 | 20647409.0 | 20760039.0 | 13288 |
| RateLimiter.read 16777216 | 3580.0 | 4660.0 | 1680 |
| EnvLoader.getInt 16777216 | 430.0 | 560.0 | 216 |
| Identifier.uuid7 16777216 | 1255.0 | 1740.0 | 240 |

| Caso / workers | mediana | p95 | ops/s | pico por worker |
|---|---:|---:|---:|---:|
| shared workers=1 | 72934.5 | 137259.0 | 12522.7 | 47720 |
| shared workers=2 | 329442.5 | 553085.0 | 6203.9 | 64104 |
| shared workers=4 | 1021042.0 | 1822935.0 | 3776.2 | 96872 |
| sharded workers=1 | 72014.5 | 119129.0 | 13708.1 | 47760 |
| sharded workers=2 | 71260.0 | 126219.0 | 26042.1 | 47760 |
| sharded workers=4 | 71619.5 | 124429.0 | 53083.2 | 47760 |
| limited workers=1 | 44020.0 | 58079.0 | 22736.9 | 30376 |
| limited workers=2 | 149458.5 | 180569.0 | 13098.2 | 30376 |
| limited workers=4 | 313757.0 | 380177.0 | 12457.6 | 30376 |
| query workers=1 | 58909.5 | 76080.0 | 16123.9 | 52160 |
| query workers=2 | 59964.0 | 84699.0 | 30863.5 | 52160 |
| query workers=4 | 59009.5 | 78929.0 | 60375.4 | 52160 |
| read workers=1 | 80745.0 | 108119.0 | 9914.4 | 1062288 |
| read workers=2 | 80884.5 | 124386.0 | 18768.3 | 1062288 |
| read workers=4 | 83424.0 | 124519.0 | 34483.6 | 1062288 |
| copy workers=1 | 541800.0 | 648085.0 | 1799.0 | 33464 |
| copy workers=2 | 533540.0 | 632219.0 | 3619.3 | 33464 |
| copy workers=4 | 537880.0 | 619435.0 | 7108.6 | 33464 |
