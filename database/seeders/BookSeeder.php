<?php

namespace Database\Seeders;

use App\Enums\BookFormat;
use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Genre;
use Carbon\CarbonImmutable;
use Database\Factories\BookFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Dummy catalogue for local development: about 10,000 catalogue records.
 *
 * Real Bulgarian and foreign works (in Bulgarian translation or in English)
 * come first; best sellers among them get several copies and extra large-print
 * and audiobook editions. The rest are generated titles by generated authors
 * so the catalogue is big enough to page, search and filter. Covers are dummy
 * images from `public/images/covers`.
 *
 * Run it on a fresh database: `php artisan migrate:fresh --seed`.
 *
 * @phpstan-type Work array{0: string, 1: string, 2: int, 3: list<string>, 4?: bool}
 */
class BookSeeder extends Seeder
{
    /** How many catalogue records to create. */
    public int $count = 10000;

    /**
     * Works by Bulgarian authors: title, author, year first published, genres, best seller.
     *
     * @var list<Work>
     */
    private const array BULGARIAN_WORKS = [
        ['Под игото', 'Иван Вазов', 1894, ['fiction'], true],
        ['Немили-недраги', 'Иван Вазов', 1883, ['fiction']],
        ['Чичовци', 'Иван Вазов', 1885, ['fiction']],
        ['Нова земя', 'Иван Вазов', 1896, ['fiction']],
        ['Епопея на забравените', 'Иван Вазов', 1884, ['poetry']],
        ['Бай Ганьо', 'Алеко Константинов', 1895, ['fiction'], true],
        ['До Чикаго и назад', 'Алеко Константинов', 1894, ['fiction']],
        ['Записки по българските въстания', 'Захари Стоянов', 1884, ['history'], true],
        ['История славянобългарска', 'Паисий Хилендарски', 1762, ['history']],
        ['Песни и стихотворения', 'Христо Ботев', 1875, ['poetry'], true],
        ['Безсъници', 'Пейо Яворов', 1907, ['poetry']],
        ['Подир сенките на облаците', 'Пейо Яворов', 1910, ['poetry']],
        ['Сън за щастие', 'Пенчо Славейков', 1907, ['poetry']],
        ['Кървава песен', 'Пенчо Славейков', 1913, ['poetry']],
        ['Да бъде ден!', 'Христо Смирненски', 1922, ['poetry']],
        ['Стихотворения', 'Димчо Дебелянов', 1920, ['poetry']],
        ['Моторни песни', 'Никола Вапцаров', 1940, ['poetry']],
        ['Гераците', 'Елин Пелин', 1911, ['fiction']],
        ['Ян Бибиян', 'Елин Пелин', 1933, ['children'], true],
        ['Ян Бибиян на Луната', 'Елин Пелин', 1934, ['children']],
        ['Старопланински легенди', 'Йордан Йовков', 1927, ['fiction'], true],
        ['Вечери в Антимовския хан', 'Йордан Йовков', 1928, ['fiction']],
        ['Чифликът край границата', 'Йордан Йовков', 1934, ['fiction']],
        ['Жътварят', 'Йордан Йовков', 1920, ['fiction']],
        ['Патиланско царство', 'Ран Босилек', 1927, ['children']],
        ['Тошко Африкански', 'Ангел Каралийчев', 1929, ['children']],
        ['Ръжено зърно', 'Ангел Каралийчев', 1925, ['fiction']],
        ['Тютюн', 'Димитър Димов', 1951, ['fiction'], true],
        ['Осъдени души', 'Димитър Димов', 1945, ['fiction']],
        ['Железният светилник', 'Димитър Талев', 1952, ['fiction'], true],
        ['Илинден', 'Димитър Талев', 1953, ['fiction']],
        ['Преспанските камбани', 'Димитър Талев', 1954, ['fiction']],
        ['Крадецът на праскови', 'Емилиян Станев', 1948, ['fiction']],
        ['Иван Кондарев', 'Емилиян Станев', 1964, ['fiction']],
        ['Антихрист', 'Емилиян Станев', 1970, ['fiction']],
        ['Време разделно', 'Антон Дончев', 1964, ['fiction', 'history'], true],
        ['Диви разкази', 'Николай Хайтов', 1967, ['fiction']],
        ['Лавина', 'Блага Димитрова', 1971, ['fiction']],
        ['Хайка за вълци', 'Ивайло Петров', 1982, ['fiction'], true],
        ['Естествен роман', 'Георги Господинов', 1999, ['fiction']],
        ['Физика на тъгата', 'Георги Господинов', 2011, ['fiction'], true],
        ['Времеубежище', 'Георги Господинов', 2020, ['fiction'], true],
        ['Възвишение', 'Милен Русков', 2011, ['fiction']],
        ['18% сиво', 'Захари Карабашлиев', 2008, ['fiction'], true],
        ['Емине', 'Теодора Димова', 2001, ['fiction']],
        ['Майки', 'Теодора Димова', 2005, ['fiction']],
    ];

    /**
     * Foreign works in Bulgarian translation: title, author, year first published, genres, best seller.
     *
     * @var list<Work>
     */
    private const array TRANSLATED_WORKS = [
        ['Сто години самота', 'Габриел Гарсия Маркес', 1967, ['fiction'], true],
        ['Любов по време на холера', 'Габриел Гарсия Маркес', 1985, ['fiction']],
        ['Майстора и Маргарита', 'Михаил Булгаков', 1967, ['fiction'], true],
        ['Престъпление и наказание', 'Фьодор Достоевски', 1866, ['fiction'], true],
        ['Братя Карамазови', 'Фьодор Достоевски', 1880, ['fiction']],
        ['Идиот', 'Фьодор Достоевски', 1869, ['fiction']],
        ['Война и мир', 'Лев Толстой', 1869, ['fiction', 'history'], true],
        ['Ана Каренина', 'Лев Толстой', 1878, ['fiction']],
        ['Малкият принц', 'Антоан дьо Сент-Екзюпери', 1943, ['children', 'fiction'], true],
        ['Клетниците', 'Виктор Юго', 1862, ['fiction']],
        ['Парижката Света Богородица', 'Виктор Юго', 1831, ['fiction']],
        ['Граф Монте Кристо', 'Александър Дюма', 1844, ['fiction'], true],
        ['Тримата мускетари', 'Александър Дюма', 1844, ['fiction']],
        ['Мадам Бовари', 'Гюстав Флобер', 1857, ['fiction']],
        ['Гордост и предразсъдъци', 'Джейн Остин', 1813, ['fiction'], true],
        ['Брулени хълмове', 'Емили Бронте', 1847, ['fiction']],
        ['Джейн Еър', 'Шарлот Бронте', 1847, ['fiction']],
        ['Оливър Туист', 'Чарлз Дикенс', 1838, ['fiction']],
        ['Големите надежди', 'Чарлз Дикенс', 1861, ['fiction']],
        ['1984', 'Джордж Оруел', 1949, ['fiction'], true],
        ['Фермата на животните', 'Джордж Оруел', 1945, ['fiction'], true],
        ['Великият Гетсби', 'Франсис Скот Фицджералд', 1925, ['fiction']],
        ['Да убиеш присмехулник', 'Харпър Ли', 1960, ['fiction'], true],
        ['Старецът и морето', 'Ърнест Хемингуей', 1952, ['fiction']],
        ['За кого бие камбаната', 'Ърнест Хемингуей', 1940, ['fiction']],
        ['Сбогом на оръжията', 'Ърнест Хемингуей', 1929, ['fiction']],
        ['Спасителят в ръжта', 'Джеръм Дейвид Селинджър', 1951, ['fiction']],
        ['Процесът', 'Франц Кафка', 1925, ['fiction']],
        ['Преображението', 'Франц Кафка', 1915, ['fiction']],
        ['Името на розата', 'Умберто Еко', 1980, ['fiction'], true],
        ['Махалото на Фуко', 'Умберто Еко', 1988, ['fiction']],
        ['Парфюмът', 'Патрик Зюскинд', 1985, ['fiction'], true],
        ['Алхимикът', 'Паулу Коелю', 1988, ['fiction'], true],
        ['Сянката на вятъра', 'Карлос Руис Сафон', 2001, ['fiction'], true],
        ['Хобитът', 'Джон Роналд Руел Толкин', 1937, ['fiction', 'children'], true],
        ['Властелинът на пръстените', 'Джон Роналд Руел Толкин', 1954, ['fiction'], true],
        ['Хари Потър и Философският камък', 'Джоан Роулинг', 1997, ['children', 'fiction'], true],
        ['Хари Потър и Стаята на тайните', 'Джоан Роулинг', 1998, ['children', 'fiction'], true],
        ['Хари Потър и Затворникът от Азкабан', 'Джоан Роулинг', 1999, ['children', 'fiction'], true],
        ['Хрониките на Нарния: Лъвът, вещицата и дрешникът', 'Клайв Стейпълс Луис', 1950, ['children']],
        ['Алиса в Страната на чудесата', 'Луис Карол', 1865, ['children']],
        ['Пипи Дългото чорапче', 'Астрид Линдгрен', 1945, ['children'], true],
        ['Карлсон, който живее на покрива', 'Астрид Линдгрен', 1955, ['children']],
        ['Мечо Пух', 'Алън Александър Милн', 1926, ['children']],
        ['Приключенията на Том Сойер', 'Марк Твен', 1876, ['children', 'fiction']],
        ['Приключенията на Хъкълбери Фин', 'Марк Твен', 1884, ['fiction']],
        ['Робинзон Крузо', 'Даниел Дефо', 1719, ['fiction']],
        ['Островът на съкровищата', 'Робърт Луис Стивънсън', 1883, ['children', 'fiction']],
        ['Двадесет хиляди левги под водата', 'Жул Верн', 1870, ['fiction', 'children']],
        ['Около света за осемдесет дни', 'Жул Верн', 1872, ['fiction', 'children']],
        ['Дюн', 'Франк Хърбърт', 1965, ['fiction'], true],
        ['Фондацията', 'Айзък Азимов', 1951, ['fiction']],
        ['Пътеводител на галактическия стопаджия', 'Дъглас Адамс', 1979, ['fiction']],
        ['451 градуса по Фаренхайт', 'Рей Бредбъри', 1953, ['fiction']],
        ['Марсиански хроники', 'Рей Бредбъри', 1950, ['fiction']],
        ['Убийство в Ориент експрес', 'Агата Кристи', 1934, ['fiction'], true],
        ['И тогава не остана никой', 'Агата Кристи', 1939, ['fiction']],
        ['Баскервилското куче', 'Артър Конан Дойл', 1902, ['fiction']],
        ['Шифърът на Леонардо', 'Дан Браун', 2003, ['fiction'], true],
        ['Мъжете, които мразеха жените', 'Стиг Ларшон', 2005, ['fiction'], true],
        ['Ловецът на хвърчила', 'Халед Хосейни', 2003, ['fiction'], true],
        ['Хиляда сияйни слънца', 'Халед Хосейни', 2007, ['fiction']],
        ['Крадецът на книги', 'Маркъс Зюсак', 2005, ['fiction'], true],
        ['Където пеят раците', 'Диля Оуенс', 2018, ['fiction'], true],
        ['Човек на име Уве', 'Фредрик Бакман', 2012, ['fiction'], true],
        ['Норвежка гора', 'Харуки Мураками', 1987, ['fiction'], true],
        ['Кафка на плажа', 'Харуки Мураками', 2002, ['fiction']],
        ['Пътят', 'Кормак Маккарти', 2006, ['fiction']],
        ['Цялата светлина, която не виждаме', 'Антъни Доър', 2014, ['fiction', 'history']],
        ['Sapiens: Кратка история на човечеството', 'Ювал Ноа Харари', 2011, ['history', 'science'], true],
        ['Кратка история на времето', 'Стивън Хокинг', 1988, ['science'], true],
        ['Космос', 'Карл Сейгън', 1980, ['science']],
        ['Егоистичният ген', 'Ричард Докинс', 1976, ['science']],
        ['Пушки, вируси и стомана', 'Джаред Даймънд', 1997, ['history', 'science']],
        ['Дневникът на Ане Франк', 'Ане Франк', 1947, ['history'], true],
        ['Произходът на видовете', 'Чарлз Дарвин', 1859, ['science']],
        ['Цветята на злото', 'Шарл Бодлер', 1857, ['poetry']],
        ['Сонети', 'Уилям Шекспир', 1609, ['poetry']],
        ['Хамлет', 'Уилям Шекспир', 1603, ['fiction']],
        ['Божествена комедия', 'Данте Алигиери', 1320, ['poetry']],
        ['Одисея', 'Омир', -700, ['poetry'], true],
        ['Илиада', 'Омир', -750, ['poetry']],
    ];

    /**
     * Works in English: title, author, year first published, genres, best seller.
     *
     * @var list<Work>
     */
    private const array ENGLISH_WORKS = [
        ['The Time Machine', 'H. G. Wells', 1895, ['fiction']],
        ['Middlemarch', 'George Eliot', 1871, ['fiction']],
        ['Frankenstein', 'Mary Shelley', 1818, ['fiction']],
        ['Dracula', 'Bram Stoker', 1897, ['fiction'], true],
        ['The Picture of Dorian Gray', 'Oscar Wilde', 1890, ['fiction']],
        ['Moby-Dick', 'Herman Melville', 1851, ['fiction']],
        ['Little Women', 'Louisa May Alcott', 1868, ['fiction']],
        ['Brave New World', 'Aldous Huxley', 1932, ['fiction'], true],
        ['Lord of the Flies', 'William Golding', 1954, ['fiction']],
        ['Of Mice and Men', 'John Steinbeck', 1937, ['fiction']],
        ['The Grapes of Wrath', 'John Steinbeck', 1939, ['fiction']],
        ['Beloved', 'Toni Morrison', 1987, ['fiction']],
        ['The Handmaid\'s Tale', 'Margaret Atwood', 1985, ['fiction'], true],
        ['Never Let Me Go', 'Kazuo Ishiguro', 2005, ['fiction']],
        ['The Remains of the Day', 'Kazuo Ishiguro', 1989, ['fiction']],
        ['Normal People', 'Sally Rooney', 2018, ['fiction'], true],
        ['Educated', 'Tara Westover', 2018, ['history'], true],
        ['A Short History of Nearly Everything', 'Bill Bryson', 2003, ['science'], true],
        ['The Body: A Guide for Occupants', 'Bill Bryson', 2019, ['science']],
        ['The Gene: An Intimate History', 'Siddhartha Mukherjee', 2016, ['science']],
        ['The Histories', 'Herodotus', -430, ['history']],
        ['Meditations', 'Marcus Aurelius', 180, ['history']],
        ['Leaves of Grass', 'Walt Whitman', 1855, ['poetry']],
        ['The Waste Land and Other Poems', 'T. S. Eliot', 1922, ['poetry']],
        ['Ariel', 'Sylvia Plath', 1965, ['poetry']],
        ['Selected Poems', 'Emily Dickinson', 1890, ['poetry']],
        ['Where the Wild Things Are', 'Maurice Sendak', 1963, ['children']],
        ['Charlotte\'s Web', 'E. B. White', 1952, ['children']],
        ['The Very Hungry Caterpillar', 'Eric Carle', 1969, ['children'], true],
        ['Matilda', 'Roald Dahl', 1988, ['children'], true],
        ['Charlie and the Chocolate Factory', 'Roald Dahl', 1964, ['children']],
    ];

    private const array BULGARIAN_PUBLISHERS = ['Сиела', 'Колибри', 'Жанет 45', 'Хермес', 'Бард', 'Ергон', 'Изток-Запад', 'Летра', 'Лист', 'Просвета', 'Захарий Стоянов', 'Емас', 'Софтпрес', 'Хеликон'];

    private const array ENGLISH_PUBLISHERS = ['Penguin Classics', 'Vintage', 'HarperCollins', 'Bloomsbury', 'Faber & Faber', 'Oxford University Press', 'Macmillan', 'Picador'];

    /** First letter of the shelf mark for each genre, e.g. "H-12" for history. */
    private const array SHELF_LETTERS = ['fiction' => 'F', 'bulgarian-authors' => 'B', 'history' => 'H', 'science' => 'S', 'children' => 'C', 'poetry' => 'P'];

    /**
     * Building blocks for generated titles, per language and genre.
     *
     * @var array<string, array<string, list<list<string>>>>
     */
    private const array TITLE_PARTS = [
        'bg' => [
            'fiction' => [
                ['Сянката', 'Тайната', 'Песента', 'Пътят', 'Сърцето', 'Гласът', 'Домът', 'Светлината', 'Мълчанието', 'Писмата', 'Последното лято', 'Градината', 'Часовникът', 'Островът', 'Завръщането', 'Легендата', 'Пазителят', 'Дневникът', 'Сватбата', 'Нощите', 'Огънят', 'Зимата', 'Камбаните', 'Мостът', 'Сънят', 'Портретът', 'Кладенецът', 'Наследството', 'Обещанието', 'Вратата'],
                ['на вятъра', 'на реката', 'на Балкана', 'на морето', 'на стария град', 'на нощта', 'на звездите', 'на дядо ми', 'на забравените', 'на планината', 'на есента', 'на лозята', 'на Странджа', 'на тишината', 'на фара', 'на гарата', 'на вълците', 'на липите', 'на Дунава', 'на Родопите', 'на баба Мара', 'на чужденеца', 'на художника', 'на учителката', 'на рибаря', 'на последния влак', 'на сестрите', 'на манастира', 'на Пирин', 'на сенките'],
            ],
            'children' => [
                ['Приключенията на', 'Голямото пътешествие на', 'Тайната на', 'Една година с', 'Чудесата на', 'Приказки за'],
                ['Таралежа Тошко', 'Зайчето Бук', 'лисичето Сиси', 'малката Яна', 'Мечо Буболечо', 'котарака Мърко', 'кученцето Шаро', 'врабчето Чик', 'Петьо и Пепи', 'малкия дракон', 'горските джуджета', 'хартиеното корабче'],
            ],
            'poetry' => [
                ['Стихове за', 'Песни за', 'Писма до', 'Тетрадка за', 'Елегии за', 'Сонети за'],
                ['морето', 'майка ми', 'дъжда', 'родния край', 'любовта', 'есента', 'тишината', 'града', 'птиците', 'изгубеното време', 'звездите', 'зимата'],
            ],
            'history' => [
                ['Кратка история на', 'Тайните на', 'Атлас на', 'Хроника на', 'Пътеводител из', 'Забравените страници на'],
                ['Тракия', 'българските земи', 'Възраждането', 'Първата българска държава', 'Стара София', 'Пловдив', 'Търново', 'Черноморието', 'Освобождението', 'средновековна България', 'балканските войни', 'Странджа'],
            ],
            'science' => [
                ['Науката за', 'Светът на', 'Тайните на', 'Кратко въведение в', 'Загадките на', 'Пътешествие в'],
                ['времето', 'звездите', 'съня', 'паметта', 'числата', 'растенията', 'вулканите', 'океаните', 'мозъка', 'светлината', 'гените', 'климата'],
            ],
        ],
        'en' => [
            'fiction' => [
                ['The Silent', 'The Last', 'The Hidden', 'The Secret', 'The Lost', 'The Winter', 'The Glass', 'The Paper', 'The Midnight', 'The Salt', 'The Iron', 'The Little', 'The Forgotten', 'The Burning', 'The Northern', 'The Quiet', 'The Golden', 'The Broken', 'The Summer', 'The Distant'],
                ['Garden', 'Library', 'Orchard', 'Lighthouse', 'River', 'House', 'Kingdom', 'Letters', 'Daughter', 'Map', 'Clockmaker', 'Harbour', 'Island', 'Witness', 'Forest', 'Station', 'Archive', 'Promise', 'Shore', 'Season'],
            ],
            'children' => [
                ['The Adventures of', 'A Day with', 'The Big Journey of', 'Goodnight,', 'The Secret of', 'Stories about'],
                ['Ollie Owl', 'Captain Pip', 'Little Fern', 'Benny Bear', 'the Paper Dragon', 'Milo Mouse', 'the Brave Little Boat', 'Rosie Rabbit', 'the Sleepy Moon', 'Tom and the Robot'],
            ],
            'poetry' => [
                ['Poems for', 'Songs of', 'Letters to', 'Elegies for', 'Notes on', 'Hymns to'],
                ['the Sea', 'My Mother', 'the Rain', 'Late Autumn', 'the City', 'Small Birds', 'Lost Time', 'the Morning', 'the North', 'Winter'],
            ],
            'history' => [
                ['A Short History of', 'The Age of', 'In Search of', 'The Rise and Fall of', 'An Atlas of', 'The Story of'],
                ['the Balkans', 'Empires', 'the Silk Road', 'Byzantium', 'the Ancient Thracians', 'Maps', 'the Printed Book', 'the Mediterranean', 'Salt', 'the Danube'],
            ],
            'science' => [
                ['The Science of', 'A Field Guide to', 'The Art of', 'The Hidden Life of', 'A Brief Guide to', 'Understanding'],
                ['Sleep', 'the Stars', 'the Ocean', 'Memory', 'Time', 'Birds', 'Numbers', 'Trees', 'Light', 'the Brain', 'Weather', 'Volcanoes'],
            ],
        ],
    ];

    /** Odds of each genre among generated titles. */
    private const array GENERATED_GENRE_WEIGHTS = ['fiction' => 55, 'children' => 12, 'poetry' => 8, 'history' => 13, 'science' => 12];

    private Generator $englishFaker;

    /** @var array<string, int> */
    private array $genreIds = [];

    /** @var array<string, int> Author name => id. */
    private array $authorIds = [];

    /** @var array<string, list<string>> Generated author names per language. */
    private array $generatedAuthors = [];

    private int $nextAuthorId;

    private int $nextBookId;

    private int $nextCopyId;

    /** @var list<array<string, mixed>> */
    private array $books = [];

    /** @var list<array{book_id: int, author_id: int, position: int}> */
    private array $authorBook = [];

    /** @var list<array{book_id: int, genre_id: int}> */
    private array $bookGenre = [];

    /** @var list<array<string, mixed>> */
    private array $copies = [];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call(GenreSeeder::class);

        $this->englishFaker = fake('en_US');
        $this->genreIds = Genre::query()->pluck('id', 'slug')->all();
        $this->nextAuthorId = (int) Author::query()->max('id') + 1;
        $this->nextBookId = (int) Book::query()->max('id') + 1;
        $this->nextCopyId = (int) BookCopy::query()->max('id') + 1;
        $this->generatedAuthors = [
            'bg' => $this->uniqueNames(fn (): string => $this->bulgarianName(), 900),
            'en' => $this->uniqueNames(fn (): string => "{$this->englishFaker->firstName()} {$this->englishFaker->lastName()}", 600),
        ];

        foreach (self::BULGARIAN_WORKS as $work) {
            $this->addWork($work, 'bg', isBulgarianAuthor: true);
        }

        foreach (self::TRANSLATED_WORKS as $work) {
            $this->addWork($work, 'bg', isBulgarianAuthor: false);
        }

        foreach (self::ENGLISH_WORKS as $work) {
            $this->addWork($work, 'en', isBulgarianAuthor: false);
        }

        while (count($this->books) < $this->count) {
            $this->addGeneratedBook();
        }

        $this->save();
    }

    /**
     * Add a real work: one or more editions, with more copies and formats for best sellers.
     *
     * @param  Work  $work
     */
    private function addWork(array $work, string $language, bool $isBulgarianAuthor): void
    {
        [$title, $author, $firstPublished, $genres] = $work;
        $isBestSeller = $work[4] ?? false;
        $genres = $isBulgarianAuthor ? [...$genres, 'bulgarian-authors'] : $genres;

        $editionYear = fn (): int => fake()->numberBetween(max($firstPublished, 1990), (int) now()->year);

        if ($isBestSeller) {
            $this->addBook($title, [$author], $language, BookFormat::Print, $genres, $editionYear(), fake()->numberBetween(5, 10));

            if (fake()->boolean(50)) {
                $this->addBook($title, [$author], $language, BookFormat::Print, $genres, $editionYear(), fake()->numberBetween(2, 4));
            }

            if (fake()->boolean(60)) {
                $this->addBook($title, [$author], $language, BookFormat::LargePrint, $genres, $editionYear(), fake()->numberBetween(1, 2));
            }

            if (fake()->boolean(70)) {
                $this->addBook($title, [$author], $language, BookFormat::Audiobook, $genres, $editionYear(), fake()->numberBetween(1, 2));
            }

            return;
        }

        $this->addBook($title, [$author], $language, BookFormat::Print, $genres, $editionYear(), fake()->numberBetween(1, 3));

        if (fake()->boolean(20)) {
            $this->addBook($title, [$author], $language, BookFormat::Print, $genres, $editionYear(), 1);
        }
    }

    /**
     * Add a generated title by generated authors, usually with a single copy.
     */
    private function addGeneratedBook(): void
    {
        $language = fake()->boolean(65) ? 'bg' : 'en';
        $genre = $this->weightedPick(self::GENERATED_GENRE_WEIGHTS);
        [$starts, $ends] = self::TITLE_PARTS[$language][$genre];
        $title = fake()->randomElement($starts).' '.fake()->randomElement($ends);

        $authors = [fake()->randomElement($this->generatedAuthors[$language])];

        if (fake()->boolean(6)) {
            $authors[] = fake()->randomElement($this->generatedAuthors[$language]);
        }

        $genres = $language === 'bg' && in_array($genre, ['fiction', 'children', 'poetry'], true)
            ? [$genre, 'bulgarian-authors']
            : [$genre];

        $format = BookFormat::from($this->weightedPick(['print' => 90, 'large-print' => 6, 'audiobook' => 4]));
        $year = fake()->numberBetween(fake()->boolean(70) ? 2000 : 1960, (int) now()->year);
        $copies = (int) $this->weightedPick(['1' => 72, '2' => 20, '3' => 6, '4' => 1, '5' => 1]);

        $this->addBook($title, array_values(array_unique($authors)), $language, $format, $genres, $year, $copies);
    }

    /**
     * Queue one catalogue record with its authors, genres and copies.
     *
     * @param  list<string>  $authors
     * @param  list<string>  $genres
     */
    private function addBook(string $title, array $authors, string $language, BookFormat $format, array $genres, int $year, int $copies): void
    {
        $bookId = $this->nextBookId++;
        $addedAt = $this->addedAt($year);
        $pages = fake()->numberBetween(64, 720);

        $this->books[] = [
            'id' => $bookId,
            'title' => $title,
            'isbn' => $format === BookFormat::Audiobook || ($year < 1975 && fake()->boolean(40)) ? null : fake()->unique()->isbn13(),
            'language' => $language,
            'format' => $format->value,
            'publisher' => fake()->randomElement($language === 'bg' ? self::BULGARIAN_PUBLISHERS : self::ENGLISH_PUBLISHERS),
            'published_year' => $year,
            'pages' => match ($format) {
                BookFormat::Audiobook => null,
                BookFormat::LargePrint => (int) round($pages * 1.4),
                BookFormat::Print => $pages,
            },
            'description' => null,
            'cover_image' => BookFactory::dummyCover(fake()->numberBetween(1, BookFactory::COVER_COUNT)),
            'created_at' => $addedAt,
            'updated_at' => $addedAt,
        ];

        foreach ($authors as $position => $author) {
            $this->authorBook[] = ['book_id' => $bookId, 'author_id' => $this->authorId($author), 'position' => $position];
        }

        foreach (array_unique($genres) as $genre) {
            $this->bookGenre[] = ['book_id' => $bookId, 'genre_id' => $this->genreIds[$genre]];
        }

        $shelfMark = self::SHELF_LETTERS[$genres[0]].'-'.fake()->numerify('##');

        for ($copy = 0; $copy < $copies; $copy++) {
            $copyId = $this->nextCopyId++;

            $this->copies[] = [
                'id' => $copyId,
                'book_id' => $bookId,
                'barcode' => sprintf('TL%010d', $copyId),
                'shelf_mark' => $shelfMark,
                'status' => $this->weightedPick([
                    CopyStatus::Circulating->value => 94,
                    CopyStatus::InRepair->value => 3,
                    CopyStatus::Lost->value => 2,
                    CopyStatus::Withdrawn->value => 1,
                ]),
                'acquired_on' => $addedAt->toDateString(),
                'created_at' => $addedAt,
                'updated_at' => $addedAt,
            ];
        }
    }

    /**
     * When the record was added to the catalogue: mostly over the past eight
     * years, with a few this week and this month so the "added" filters have
     * results. Never before the edition was published.
     */
    private function addedAt(int $year): CarbonImmutable
    {
        $roll = fake()->numberBetween(1, 1000);
        $from = match (true) {
            $roll <= 15 => '-7 days',
            $roll <= 45 => '-30 days',
            default => '-8 years',
        };

        $addedAt = CarbonImmutable::instance(fake()->dateTimeBetween($from));
        $published = CarbonImmutable::create($year);

        return $addedAt->lessThan($published)
            ? CarbonImmutable::instance(fake()->dateTimeBetween($published))
            : $addedAt;
    }

    private function authorId(string $name): int
    {
        if (! isset($this->authorIds[$name])) {
            $this->authorIds[$name] = $this->nextAuthorId++;
        }

        return $this->authorIds[$name];
    }

    private function bulgarianName(): string
    {
        return implode(' ', BulgarianNames::random());
    }

    /**
     * @param  callable(): string  $name
     * @return list<string>
     */
    private function uniqueNames(callable $name, int $count): array
    {
        $names = [];

        for ($attempt = 0; count($names) < $count && $attempt < $count * 10; $attempt++) {
            $names[$name()] = true;
        }

        return array_keys($names);
    }

    /**
     * Pick a key at random, in proportion to its weight.
     *
     * @param  array<int|string, int>  $weights
     */
    private function weightedPick(array $weights): string
    {
        $roll = fake()->numberBetween(1, array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;

            if ($roll <= 0) {
                return (string) $key;
            }
        }

        return (string) array_key_last($weights);
    }

    /**
     * Write everything in bulk, parents before children.
     */
    private function save(): void
    {
        $now = now();
        $authors = [];

        foreach ($this->authorIds as $name => $id) {
            $authors[] = ['id' => $id, 'name' => $name, 'created_at' => $now, 'updated_at' => $now];
        }

        DB::transaction(function () use ($authors): void {
            foreach (array_chunk($authors, 500) as $chunk) {
                DB::table('authors')->insert($chunk);
            }

            foreach (array_chunk($this->books, 500) as $chunk) {
                DB::table('books')->insert($chunk);
            }

            foreach (array_chunk($this->authorBook, 1000) as $chunk) {
                DB::table('author_book')->insert($chunk);
            }

            foreach (array_chunk($this->bookGenre, 1000) as $chunk) {
                DB::table('book_genre')->insert($chunk);
            }

            foreach (array_chunk($this->copies, 1000) as $chunk) {
                DB::table('book_copies')->insert($chunk);
            }
        });
    }
}
