<?php

namespace App\Support;

/** Export daftar siswa PDF berkop sekolah, tanpa library tambahan. */
class ExportPdfSiswa
{
    private const LOGO_KIRI =
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAQDAwMDAgQDAwMEBAQFBgoGBgUFBgwICQcKDgwPDg4MDQ0PERYTDxAVEQ0NExoTFRcY'
        . 'GRkZDxIbHRsYHRYYGRj/2wBDAQQEBAYFBgsGBgsYEA0QGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgY'
        . 'GBgYGBgYGBj/wAARCACNAFMDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUF'
        . 'BAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVW'
        . 'V1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi'
        . '4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAEC'
        . 'AxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVm'
        . 'Z2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq'
        . '8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD7+x7mjHuaKKLAGPc0Y9zRRRYAx7mjHuaKKLAGPc0Y9zRRRYAx7mjHuaKKLAGPc0UUUWAK'
        . 'KKKACiiigAooooAKKKKACiiigAooooAKQmkJ9TQGGOcUmGouaUdKjMi9zigSKTgNSuurCz7ElFN3Z6HNL19jTQhaKB0opjCiiigA'
        . 'ooooA+e9R/aRa6t1ufCvhS+vrVpPJF3cMIYwxOAecnFctdfFT4vanJq9gJ9F0m4s4/OURRmV3XGeCTXOW0NvZ3+oeHYm/wBB1OL7'
        . 'ZYN2DAZwKdFqKvrmj6m5bN5bPp9xk/xqCAD7mvyPFcUYypJqOiKr5jToycYR1QmneMfizf6lplvP8QeL6Bpty2aDYR26VBB46+L+'
        . 'yCa38do2/UDZLHLZphsdzjmq/ha21K71/SxZWck6WJnhkdFyE64BqDSln0/xPYWmqWzQtDc3F2yOMHAGQf5VP9pZjGPtG9Dned1U'
        . 'tYaHodv8Zfihpes6hb3Nlo2rWmmpm4eMmFm47dRn8K6zSv2kdGjmsrbxZot9oct2AYnkXfE2enzD/CvINOla906OE5WbWr8zO245'
        . 'EKE/px3rP8SXNpqOna94jumK2tpF9ksQO7rjkD8K6cv4nxaqxhN3TOzDY6liGoyja59vW11Fd2qXELho3UMreoPSp65P4b3jah8L'
        . '9EvGJLS2cbHP+7XWV+o0pucFLuRUioycUFFFFaEBRRRQB8MuJ7axOmo5e60pheWMn/PSA8kZ+marzzvfX5sNP3M95NHfWKDgbj94'
        . 'fnmkvVvNNaKPcJriwXzbaQNn7Tbt1X3IzXWeGNJ0bTdQ0PxKt60m0vNHasvKhuo/A5xX5BlGWSxVfbRM8arTlPESXmd14V0nVPDV'
        . 'lLaQ24S4nYzzgP0Ldf4aw/iD4f1rVrKfV7a0U3kcJgkw+T5bd8bRXfaRfjWtRlu7ZzGjjaSCAePXNV73XYtLuruG9LSB8r68Y/lX'
        . '6ZVy6nKg6KR6DoLk5TwGK+aOCd7Qb5EjTS7MdPnIG8j0xzTdZhs59InsLiUJpOj27eY+cCacj9a1NZ02x0PSk1u1uJJ5XuGitYQg'
        . 'CiR+re+Aawr7To7zwjeWskuLC0Q+Y+f+Pm4Y4x+Ga/Ma+XSwuKUX3OLAwlDExR9ffCH/AJI5oBwQDZoQCK7kdK5f4eWJ034a6LZM'
        . 'CDFaRr/46K6gdK/WcLHlpRXke3Xd6jYtFFFdBkFFFFAHwn4c0qTVbKzs1vhNb2+MTvjfbsDho2HcHmvQRDZKkGnCJ0S3JJk4A244'
        . '4/GvAP2kfD3xF8A/F25g8Ja6+naZesbiJfPWJNzHkZPvmvB28bfHPLNFres3BVmhJgYycjk9M/XNeRlmW08IpJbs1xGGUJ866n6J'
        . '6abeAKkElxGRuDeSFbPPWq+qR2tw7hppPPZj8zEbtoHPFfAo8W/GG3it31L4hNpTXEe8JdXGxwCcZIFMTxJ8d5Z5Svim4+ThHe8R'
        . 'RMPWMk/N+FetsZ3PuW903T9R0lLQIPmyYpMAmPjBfPY1wX/COXGq+KtD8L3DlQ9+ghsoWyXRTuaViK+V4vFHxt+zP9q8ZSWbjloL'
        . 'i9SNwo/i2k5x/OvsD9jzwr4j1rUrnxt4p1h9XWBfJtJmBxk9SMgH2rx8flcK9WM3ub4bDRUnWfQ+yrGBbaxigQYVFCgegHSrI6U1'
        . 'QABjpTxxXrxjypI53LmbYUUUVQBRRRQB4n+0j8Irf4o/Cy6toYwdStVMtswHORzj/Cvy61TwhfaHqLwa34zi0m8DMnkTGQuqjjkq'
        . 'MCv2udVZcGvj/wDan/ZetvGkUnjHwva+XfoN11DCvMg7so7n2rGXuu6O6jONWHs579D8+7nSdB1S4WD/AITaS6vgmxZLmFliY+m8'
        . '84+tObw/4bs4o01XxsJLlPm2WkbSIqj+ENxg/SrWoW3hfQNYbR7/AMNXuFYxzTzyHzU7blTgZB7Gug8IaNa+N/EVt4U8NeBkvoXd'
        . 'VinfcsrHuzsO3tVOorXMlhanPySRd+Gvw40P4keNbXQtBt9Y1GedwDczsEWId8jBzxz1r9Yfh34L07wF4B0/w7p0SpFbRBSyjG5s'
        . 'cn8685/Z/wDgPpHwo8MieS1hbV7pQZ3AJ8sddik9hmvcRjFTBX95mmIqRjFUobC4GBS0gzn2pa2OIKKKKACiiigDyB/jnbxKwk8L'
        . 'amrKpY5aPgDv96kk+NkEoC/8IlqpypcZMfK+o+b3rw/wdpOs/Ea0uLzTNGSeFGZHM8+3IZeg4rbX4LfEU29nC8ERjgjaH/j7GdpY'
        . 'Njp2wBXw9LG5pUV7HuVsHToz5Wcf8Zfh74O+KN79u03whqGn6z99zGIgJF6ZK7+vvXYfCGz8G/CjSEt9J8F6lPqW3bNdkw7s9wPm'
        . '4Fb2l/Dbx3pd5HdRaLayMAUYvd5JB7dKyb/4MeNrzco0uCMMxYut582SSRzj3rnhic19o1ynRKtB0+Q9Nl+N0VvB5r+EtXC87eYy'
        . 'SewxvpJvjrb20Qebwpq6qSAD+7PXp/FXmJ+DHjxVsUisI1+zw+ST9sBLjOc9OteeeKH1L4e6mNG8RWks90sYKhJt29S2VHTqK3rY'
        . '7M6ceZxMsNgKdafLGx9T6L8a/CWoxTi/mfSrmB/Lkt7vAcH8Ca6nQPGvh3xLczW+i6nDeSQjMixc7PrXy74T8RaVLpGo3upXenWN'
        . '7eSmWKKaRWKZXAz+PNerfAbX/DF1p13pVj5S6xG++8defPP98NjkYxxXXkmd4nGVpUq0bWDMMsp4eDcXqe2g5HNLTQeBTq+uPACi'
        . 'iigClZaTYadGY7O1hgU8kRoFBPrxVvYK4T/hYsn/AECU/wC/3/2NL/wsWT/oEp/3+/8AsaSilsOUnJ3bO6CKOgo2L6Vwv/CxZP8A'
        . 'oEp/3+/+xo/4WLJ/0CU/7/f/AGNFkI7vaMYrNvdA0nUJvNvLC3mbGN0kYY/mRXLf8LFk/wCgSn/f7/7Gk/4WLJ/0CU/7/H/4mlKE'
        . 'ZKzRUZyi7xdjpB4U8PDppFl1z/qV/wAKsWWhaTp03nWWn20EmMF44lUn8QK5P/hYsn/QJT/v9/8AY0v/AAsWT/oEp/3+/wDsaiNG'
        . 'EXdIp1Zy0bO7wKWuD/4WLJ/0CU/7/f8A2NH/AAsWT/oEp/3+/wDsa1MzvKK4P/hYsn/QJT/v9/8AY0UAf//Z';

    private const LOGO_KANAN =
        '/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAAQDAwMDAgQDAwMEBAQFBgoGBgUFBgwICQcKDgwPDg4MDQ0PERYTDxAVEQ0NExoTFRcY'
        . 'GRkZDxIbHRsYHRYYGRj/2wBDAQQEBAYFBgsGBgsYEA0QGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgYGBgY'
        . 'GBgYGBgYGBj/wAARCACNAFMDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcICQoL/8QAtRAAAgEDAwIEAwUF'
        . 'BAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRolJicoKSo0NTY3ODk6Q0RFRkdISUpTVFVW'
        . 'V1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi'
        . '4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAAAAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAEC'
        . 'AxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLRChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVm'
        . 'Z2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaXmJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq'
        . '8vP09fb3+Pn6/9oADAMBAAIRAxEAPwD7+x7mjHuaKKLAGPc0Y9zRRRYAx7mjHuaKKLAGPc0Y9zRRRYAx7mjHuaKKLAGPc0UUUWAK'
        . 'KKKACiiigAooooAKKKKACiiigAooooAKTPNGe9NLDNRKSjuA/NJmmb19RR5i+1Z/WKf8w7MfmjNM8xfUUeYuPvUfWKf8yCzH5pc1'
        . 'H5ieoo81PUUfWaX8yCzH5ozTPNT1FHmpuxkUvrNL+ZBysfzRSA8UVrzCBicV5pqGrSHx5f6Qbq5SSNFlC7yBtPHFel44rwT4wXX/'
        . 'AAi/xZ0DxFEZBHcD7PcgNwVzxXh8R4Cvi8DUjhpWna6MamJWHanLY7bzLr/n8n/7+Gq2oa2ujaa97f6lJFAmAWZz1PSpY5FlhSWM'
        . '5V1DAjpzVbVdKsdY0uSw1G3SeBxyrjcAexx7V/K/9v5hQxTo4iq0k7M+rpU6dSmpxWjH6T4oj1iEvYahM+G2lWJVh9R1/GuOHxZ1'
        . 'CPX9X0uWB/NtpfLs13H/AEkgc847VVS00X4e6it3cyXdw0sZjjEMQCoM5OcY5rIvPit4UOo2N1Bp0m0s8kj+UCche3v2r6fA5ji5'
        . 'ycqcnOL2uyXRjtY9QTxY9v4Wj1rU7z7LGYxI4LZC8dB6/SjSPGUWtLizvpPM2h/LkG1tp6NjuDXn/wDwnfg7xELCwuNKvHt5JAsK'
        . 'vHhM8Dnn3rt9M8PaTpV1Jc2VsEllUKWLbvl6hR6CvLx+bYvDUn7WpJTe2pUKMG9jd/tC9PPnt+dZ+s+IrrS9Je5e5cNkImP7xIAF'
        . 'T87ue5rzfxXqc+s/Fnw94SsMyBJ1nuVBwMDmvR4Gq5lnOZRpub5Vv2PPzfEUsJSv1Z9CWXmDToA7szbBkv1/GipYkAhUDpiiv6aj'
        . 'huVWueQqjavYmPSvDP2lNJkuvANtqMKjNrOCzE9jxXuleefGXTDqXwk1aJQCUj8wZGenNenglF1oqWz0PNzinz4Wdtzzr4R+JBrf'
        . 'giO1lk3XNoRE4LckdjXoBx9a8B+CNjO3iQXWnajbOWTZPZu+2Qj1Ud69/dWjfbKCrdcEYr+YvFjhGrluayq0IPklrserwhmaxGCU'
        . 'ZvWOgx40kIMqq2Om7muQ12DTU8X6Cn2e2UGWQY8tRkbDxjFd1p1ql/cmPzCoAzxVTxHaxxeO/CkKoCDPID2z8hrLg/gzG42i6rk0'
        . 'mtj6SeLhCVrEUdvZlF8q3hCg7l2qAAfarAHetPWbBIMXCM2WbG3HArL35wq4P0r5HiThzG4DFexmnJdDSjXjON0VtSv4dM0m41Cd'
        . 'wqQxlyfp0rxb4OTXHij4/T6zcHeyK8oyeingCu++K1rev4Dkh/tCDTbeRh5ss7bSw9FHc+1Yv7M+mwi81q+UK+11iSUrgkda/onw'
        . 'm4WeWZXUxteNpy7n5rxDjnisyhh4P3UfSSrhFHsKKOaK+8uj6JKysSVkeI7YXnhi+gZdweB124znIrXNQTLuiYYzkVpTlyyTMMRB'
        . 'Tpyi+x+fEV7qHh7xS91p8slvdW0zbMccg+lfXfgXxLafETwHFekhL6MeXOFwCG9fpXzL418OX0vxn1PRNMgea4luTsUDP3uc+wr6'
        . 'Z+F3w/XwN4REQIfUJwJJznIz6Cvp+J8NgsdhKaqxTdj8+4XWKoYyol8NzsYba3traN4gq4+QnHU1U1Owhu9a0q+mJD2cjSKMdcjb'
        . 'WnKwAXchKk9D/Ca5fX9RuU8a+HI45dkTzyeYoONyhO/4ivjKNClh4KnBWSP0+F5tts6iSMTOofBT7xBqjLbWNs0upSgLFEpbGMAY'
        . '61cScSSblQA4xnPWo9S0631jR7jTbpWFvMhRgDgnPGQayq5ZhcXUjOtFOxzYidSFKShufG3xM8dX/jLxdO7zuNPgYpBCOAAO/ueK'
        . '+gv2dNMFn8LkuRtJuZmk4GD6V87fEPwFqXgnxPJayRu9nIxNvMBkMD2+tfXfws0hNI+F2j2ibuIFc7+uWGT/ADr77Np0KWAp0qG2'
        . 'h+c5DQr1MyqTr9Dsz1NFL3or41I/SLjqY3cU+mHqeaolnzf8SvFMHw3+Ls+qWehw3NzfQq7TyNyMdQPSsQftMa4EyuhWpxzgPWt+'
        . '0/pDj+ydWjVMDdC5zgknpXzH9uurd9t3ATg9VOa+zwkMHVwqlWV3ax+eV6GP+uShhWl1sfc/hfx4nirwtbarHbxr5nDoDwrd6n1P'
        . 'xHplnNbvqUEIeVwkRYZO48V86fA/x5Y2mpT6DfXqwwzDfEJm2gMPrXuGorpOsQ23m3kZSGUTIVcdR/Sv5U4zzXM8szadOnJuk9j9'
        . 'WyfC1Z4Ze2jaR1v9tuDnyI14wK8b8SftE3umeJbnT9P0i3migYp5jtySK2/HnjrSfDvg69nS/ha6ZDHHGrAsSfavkybWXuJ2lihk'
        . 'lkclmJ9TX6F4SVcRj3Otmbbj0Xc8Di3DY2EUsHGy6tnuWqfGK78diDQb7w1aym4lVEZW+ZGJHIr6u0W2FpolrbAECONV568Cvhr4'
        . 'Q2F3qvxV0aF4hvWbzcZxgLzX3hAAIlAORiv1jP4UqcoQoqy3sfOcMqtJ1J19XtckzRSUV86fYWHU3A6U6kPXpQBzPjHwbpPjLQ30'
        . 'zV4TJETlWU/Mh9RXyp8Qfgjr/hQy3djG2p6bnO+NctGPcV9oYHvUc0EU8bJIgYEYIPevRwWZzw2jV49UeNjsohiHzwdpdz80Z9Cs'
        . 'pb0SOJY2U7flJyPWvbdB+A2i6v4etdRs/FWrmOdA+PMzt9vzzXrvxC+A2i+Iw+oaIE07UDk/KvyOfcdq4bwbJ4i8DaZqvhvWtOuT'
        . 'cQKXtAFykvspr5fjvL4ZhhoV8uSVTroLJc3zTLarpYl80ejPEPHfgTQ9C8XtplnqF9fNCAXaaTPzdwBVzwf4B1zxVqAtNCsGMZbD'
        . 'TsMIn1NeyeDvgVqfiLWG8Q+Nd0EM8nnfZAcu4POG9BX0Xonh3SdA02Oy0uyit4UGAqDH5+tfU5PPD5RgoUqcb1bavzODELMc4rzl'
        . 'iJ2p30R558M/gxpPgp49TuGN3qu3mY8BM9dtesKMCjApw6Vx18RUry56jPewmDp4WHJATFFLRWJ1hSY561wn/CxZP+gSn/f7/wCx'
        . 'o/4WLJ/0CU/7/f8A2NAHeUmK4T/hYsn/AECU/wC/3/2NH/CxZP8AoEp/3+/+xoA7vaPU1DJZWssiySwI7L91mUEiuK/4WLJ/0CU/'
        . '7/f/AGNH/CxZP+gSn/f7/wCxoJcU90d0EA6cClAxXCf8LFk/6BKf9/v/ALGj/hYsn/QJT/v9/wDY0FWO8org/wDhYsn/AECU/wC/'
        . '3/2NH/CxZP8AoEp/3+/+xoA7yiuAb4lsjbTowJHcXGP/AGWigD//2Q==';

    public static function buat(string $namaKelas, iterable $siswas): string
    {
        $rows = [];
        $no = 0;
        foreach ($siswas as $s) {
            $rows[] = [(string) ++$no, (string) ($s->nisn ?? ''), (string) ($s->user->name ?? ''),
                (string) ($s->jenis_kelamin ?? ''), (string) ($s->ttl ?? '')];
        }

        $pages = [];
        $perPage = 34;
        foreach (array_chunk($rows, $perPage) ?: [[]] as $i => $chunk) {
            $pages[] = self::halaman($namaKelas, $chunk, $i === 0);
        }

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        foreach ($pages as $i => $_) $kids[] = (7 + $i * 2) . ' 0 R';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = self::gambar(self::LOGO_KIRI);
        $objects[6] = self::gambar(self::LOGO_KANAN);
        foreach ($pages as $i => $stream) {
            $pageObj = 7 + $i * 2;
            $contentObj = $pageObj + 1;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /LogoKiri 5 0 R /LogoKanan 6 0 R >> >> '
                . '/Contents ' . $contentObj . ' 0 R >>';
            $objects[$contentObj] = self::stream($stream);
        }

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        ksort($objects);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        return $pdf . "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
    }

    private static function halaman(string $namaKelas, array $rows, bool $kop): string
    {
        $c = '';
        $y = 806;
        if ($kop) {
            $c .= "q 42 0 0 71 36 724 cm /LogoKiri Do Q\n";
            $c .= "q 42 0 0 71 517 724 cm /LogoKanan Do Q\n";
            $c .= self::teksTengah('PEMERINTAH KABUPATEN SUMEDANG', 782, 13, true);
            $c .= self::teksTengah('DINAS PENDIDIKAN', 766, 13, true);
            $c .= self::teksTengah('SMP NEGERI 1 SUMEDANG', 748, 16, true);
            $c .= self::teksTengah('Jalan Kebonkol No. 18 Kelurahan Regolwetan Kecamatan Sumedang Selatan 45311', 733, 9.5, false);
            $c .= "1.6 w 36 722 m 559 722 l S\n0.5 w 36 719.5 m 559 719.5 l S\n";
            $y = 694;
        }
        $c .= self::teksTengah('DAFTAR SISWA KELAS ' . strtoupper($namaKelas), $y, 13, true);
        $y -= 26;

        $x = [36, 68, 150, 340, 378, 559];
        $headers = ['No', 'NISN', 'Nama Siswa', 'J/K', 'Tempat Tanggal Lahir'];
        $c .= "0.09 0.23 0.39 rg 36 " . ($y - 20) . " 523 20 re f 0 g\n";
        foreach ($headers as $i => $h) {
            $c .= self::teks($h, $x[$i], $x[$i + 1], $y - 14, 10, true, true, true);
        }
        $y -= 20;
        foreach ($rows as $r) {
            $c .= "0.5 w 36 " . ($y - 18) . " 523 18 re S\n";
            foreach ($x as $xx) $c .= "$xx $y m $xx " . ($y - 18) . " l S\n";
            foreach ($r as $i => $val) {
                $c .= self::teks($val, $x[$i], $x[$i + 1], $y - 13, 9.5, false, $i !== 2 && $i !== 4, false);
            }
            $y -= 18;
        }
        return $c;
    }

    private static function teksTengah(string $t, float $y, float $size, bool $bold): string
    {
        return self::teks($t, 36, 559, $y, $size, $bold, true, false);
    }

    private static function teks(string $t, float $x1, float $x2, float $y, float $size, bool $bold, bool $center, bool $white): string
    {
        $t = self::potong($t, ($x2 - $x1 - 8) / ($size * 0.52));
        $w = strlen($t) * $size * 0.52;
        $x = $center ? $x1 + max(2, (($x2 - $x1) - $w) / 2) : $x1 + 5;
        $color = $white ? '1 1 1 rg' : '0 g';
        return "BT /" . ($bold ? 'F2' : 'F1') . " $size Tf $color $x $y Td (" . self::escape($t) . ") Tj ET\n";
    }

    private static function potong(string $t, float $max): string
    {
        return mb_strlen($t) > $max ? mb_substr($t, 0, max(1, (int) $max - 1)) . '…' : $t;
    }

    private static function escape(string $t): string
    {
        $t = mb_convert_encoding($t, 'Windows-1252', 'UTF-8');
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $t);
    }

    private static function gambar(string $b64): string
    {
        $jpg = base64_decode($b64);
        return '<< /Type /XObject /Subtype /Image /Width 83 /Height 141 /ColorSpace /DeviceRGB '
            . '/BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($jpg) . " >>\nstream\n" . $jpg . "\nendstream";
    }

    private static function stream(string $s): string
    {
        $z = gzcompress($s);
        return '<< /Length ' . strlen($z) . " /Filter /FlateDecode >>\nstream\n" . $z . "\nendstream";
    }
}
