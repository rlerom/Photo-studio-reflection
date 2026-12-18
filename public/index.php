<?php

declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');

$authPath = dirname(__DIR__) . '/auth.php';
if (!is_file($authPath)) {
    throw new RuntimeException('auth.php not found at ' . $authPath);
}
require $authPath;

startLoginSession();

$method  = $_SERVER['REQUEST_METHOD'];
$error   = '';
$success = '';
$user    = $_SESSION['user'] ?? null;
$csrf    = $_SESSION['csrf'] ?? '';

if ($method === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $token  = $_POST['csrf'] ?? '';

    if ($action === '') {
        if ($user === null) {
            $error = 'Необходимо авторизоваться.';
        } elseif (!checkFormToken($token)) {
            $error = 'Недействительный токен. Обновите страницу.';
        } else {
            $success = 'Ваш вопрос успешно отправлен!';
        }
    }
    elseif ($action === 'login') {
        if (!checkFormToken($token)) {
            $error = 'Недействительный токен. Обновите страницу.';
        } else {
            $login    = trim((string) ($_POST['login'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($login === '' || $password === '') {
                $error = 'Введите логин и пароль.';
            } elseif (loginUser($login, $password)) {
                // PRG: чтобы при обновлении страницы не было повторного POST
                header('Location: ' . $_SERVER['REQUEST_URI'], true, 303);
                exit;
            } else {
                $error = 'Неверный логин или пароль.';
            }
        }
    }
    elseif ($action === 'logout') {
        if (!checkFormToken($token)) {
            $error = 'Недействительный токен. Обновите страницу.';
        } else {
            logoutUser();
            header('Location: ' . $_SERVER['REQUEST_URI'], true, 303);
            exit;
        }
    }
    else {
        $error = 'Неизвестное действие.';
    }
}


function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/style.css">
    <script src="js/main.js" defer></script>
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a href="#" class="logo">Отражение</a>

            <nav class="site-nav">
                <a class="site-nav__link" href="#services">Услуги</a>
                <a class="site-nav__link" href="#portfolio">Портфолио</a>
                <a class="site-nav__link" href="#prices">Цены</a>
                <a class="site-nav__link" href="#reviews">Отзывы</a>
                <a class="site-nav__link" href="#contacts">Контакты</a>
            </nav>

        <?php if ($user !== null): ?>
            <div class="account">
            <span id="account-name"><?= escape((string) ($user['name'] ?? '')) ?></span>
            <form method="post">
                <input type="hidden" name="action" value="logout">
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <button type="submit">Выйти</button>
            </form>
        </div>
        <?php else: ?>
            <a class="account__login-btn" href="#login-section">Войти</a>
        <?php endif; ?>
        </div>
        
    </header>

    <main>
        <section class="hero">
            <div class="hero__background">
                <div class="container hero__container">
                    <div class="hero__content">
                        <p class="hero__subtitle">ФОТОСТУДИЯ</p>
                        <h1 class="hero__title">ОТРАЖЕНИЕ</h1>

                        <div class="hero__divider"></div>

                        <p class="hero__tagline">Фото на документы<br>быстро и качественно</p>

                        <p class="hero__description">
                            Сделаем фотографию для паспорта, студенческого билета,
                            водительского удостоверения и других документов.
                        </p>
                        
                        <div class="hero__bottom">
                            <a href="#contact-us-form" class="button">Связаться с нами</a>
                            <p class="hero__note"> отвечаем на каждый ваш вопрос</p>
                        </div>
                    </div>

                    <img
                        class="hero__image"
                        src="assets/images/hero-girl.png"
                        alt=""
                        width="600"
                        height="500"
                    >
                </div>
            </div>
        </section>

        <section id="services" class="services">
            <div class="container">
                <h2 class="section-title">Услуги фотостудии</h2>
                <div class="services__list">
                <article class="service-card">
                    <img
                    class="service-card__image"
                    src="assets/images/documents-photo.jpg"
                    alt="Пример фотографии на документы"
                    width="400"
                    height="630"
                    >
                    <div class="service-card__content">
                    <h3 class="service-card__title">Фото на документы</h3>
                    <p class="service-card__text">
                        Фотографии на паспорт, водительское удостоверение,
                        студенческий билет, пропуск и другие документы.
                    </p>
                    </div>
                </article>

                <article class="service-card">
                    <img
                    class="service-card__image"
                    src="assets/images/portrait-photo.jpg"
                    alt="Портретная фотография девушки"
                    width="400"
                    height="600"
                    >
                    <div class="service-card__content">
                    <h3 class="service-card__title">Портретная съёмка</h3>
                    <p class="service-card__text">
                        Индивидуальная фотосессия для социальных сетей, личного архива
                        или профессионального портфолио.
                    </p>
                    </div>
                </article>

                <article class="service-card">
                    <img
                    class="service-card__image"
                    src="assets/images/family-photo.jpg"
                    alt="Семейная фотография в студии"
                    width="400"
                    height="600"
                    >
                    <div class="service-card__content">
                    <h3 class="service-card__title">Семейная фотосессия</h3>
                    <p class="service-card__text">
                        Тёплые фотографии для семьи: родители, дети, пары
                        и несколько поколений вместе.
                    </p>
                    </div>
                </article>

                <article class="service-card">
                    <img
                    class="service-card__image"
                    src="assets/images/restoration-photo-double.jpg"
                    alt="Фотография до и после реставрации"
                    width="400"
                    height="250"
                    >
                    <div class="service-card__content">
                    <h3 class="service-card__title">Реставрация фотографий</h3>
                    <p class="service-card__text">
                        Реставрация старых фотографий любой сложности.
                    </p>
                    </div>
                </article>
                </div>
            </div>
        </section>

        <section id="portfolio" class="portfolio">
            <div class="portfolio__header">
                <h2 class="section-title section-title--light">Портфолио</h2>
                <p class="section-text section-text--light">Несколько примеров работ нашей фотостудии.</p>
                <button
                    type="button"
                    id="portfolio-pause"
                    class="portfolio__pause"
                    aria-pressed="false"
                    >
                    Пауза
                </button>
            </div>
            
            <div class="portfolio__scroll-container" role="region" aria-label="Лента работ портфолио">
                <div class="portfolio-list">
                    <figure class="portfolio-card">
                        <img
                            class="portfolio-card__image"
                            src="assets/images/portfolio-document-double.jpg"
                            alt="Фотография парня на документы"
                            width="360"
                            height="250"
                        >
                        <figcaption class="portfolio-card__caption">Фото на документы</figcaption>
                    </figure>

                    <figure class="portfolio-card">
                        <img
                            class="portfolio-card__image"
                            src="assets/images/portfolio-portrait.jpg"
                            alt="Портрет девушки в фотостудии"
                            width="360"
                            height="250"
                        >
                        <figcaption class="portfolio-card__caption">Индивидуальный портрет</figcaption>
                    </figure>

                    <figure class="portfolio-card">
                        <img
                            class="portfolio-card__image"
                            src="assets/images/portfolio-family.jpg"
                            alt="Семейная фотосессия родителей с ребёнком"
                            width="360"
                            height="250"
                        >
                        <figcaption class="portfolio-card__caption">Семейная фотосессия</figcaption>
                    </figure>

                    <figure class="portfolio-card">
                        <img
                            class="portfolio-card__image"
                            src="assets/images/portfolio-baby.jpg"
                            alt="Фотография ребёнка"
                            width="360"
                            height="250"
                        >
                        <figcaption class="portfolio-card__caption">Фотографии детей</figcaption>
                    </figure>

                    <figure class="portfolio-card">
                        <img
                            class="portfolio-card__image"
                            src="assets/images/portfolio-restoration.jpg"
                            alt="Реставрация фотографии - до и после"
                            width="360"
                            height="250"
                        >
                        <figcaption class="portfolio-card__caption">Реставрация фотографии</figcaption>
                    </figure>
                </div>
            </div>
        </section>

        <section id="prices" class="prices">
            <div class="container">
                <h2 class="section-title">Цены</h2>
                <table class="price-table">
                <thead>
                    <tr>
                    <th scope="col">Услуга</th>
                    <th scope="col">Что входит</th>
                    <th scope="col">Стоимость</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                    <td>Фото на документы</td>
                    <td>Фото на паспорт и другие документы в течение 10 мин. Индивидуальный подход. Опыт работы студии - 26 лет.</td>
                    <td>от 350 ₽</td>
                    </tr>

                    <tr>
                    <td>Фотосессии</td>
                    <td>30 мин, фотосессии в интерьерной студии. В цену входит аренда нашей собственной студии, работа фотографа, помощь ассистента в позиционировании, реквизит, аксессуары</td>
                    <td>от 2 500 ₽</td>
                    </tr>

                    <tr>
                    <td>Реставрация фотографий</td>
                    <td>Реставрация старых фотографий любой сложности</td>
                    <td>от 400 ₽</td>
                    </tr>
                </tbody>
                </table>

                <p class="section-note">
                Точную стоимость дополнительных услуг можно уточнить у администратора.
                </p>
            </div>
        </section>

        <section id="reviews" class="reviews">
            <div class="container">
                <h2 class="section-title section-title--light" id="reviews-title">Отзывы клиентов</h2>
                <div class="reviews__list" data-reviews-list aria-busy="false"></div>
                <p class="reviews__status" data-reviews-status role="status"></p>

                <button
                    type="button"
                    class="button reviews__retry"
                    data-reviews-retry
                    hidden
                >
                    Попробовать ещё раз
                </button>
            </div>
            <template id="review-card-template">
                <article class="review-card">
                    <h3 class="review-card__title"></h3>
                    <p class="review-card__text"></p>
                </article>
            </template>
        </section>

        <?php if ($user !== null): ?>
                <section id="contacts" class="contacts">
            <div class="container">
                <h2 class="section-title">Остались вопросы?</h2>
                <p class="subtitle">
                Оставьте свои контакты, и мы свяжемся с вами, чтобы ответить на вопросы
                о съёмке, стоимости или подготовке к фотосессии.
                </p>

                <?php if ($error !== ''): ?>
                    <p class="error" role="alert"><?= escape($error) ?></p>
                <?php endif; ?>
    
                <?php if ($success !== ''): ?>
                    <p class="success" role="status"><?= escape($success) ?></p>
                <?php endif; ?>

                <form id="contact-us-form" class="contact-us-form" action="#" method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                <div class="contact-us-form__input-field" data-field>
                    <label for="name">Ваше имя</label>
                    <input
                    type="text"
                    id="name"
                    name="name"
                    autocomplete="name"
                    required
                    minlength="2"
                    aria-describedby="name-error"
                    data-required-message="Введите имя"
                    >
                    <p class="contact-us-form__error" id="name-error" data-error></p>
                </div>

                <div class="contact-us-form__input-field" data-field>
                    <label for="phone">Номер телефона</label>
                    <input
                    type="tel"
                    id="phone"
                    name="phone"
                    autocomplete="tel"
                    required
                    pattern="\+?[\d\s\-\(\)]{10,18}"
                    aria-describedby="phone-error"
                    data-required-message="Введите номер телефона"
                    data-pattern-message="Формат: +7 900 123-45-67"
                    >
                    <p class="contact-us-form__error" id="phone-error" data-error></p>
                </div>

                <div class="contact-us-form__input-field" data-field>
                    <label for="email">Электронная почта</label>
                    <input
                    type="email"
                    id="email"
                    name="email"
                    autocomplete="email"
                    required
                    aria-describedby="email-error"
                    data-required-message="Введите email"
                    >
                    <p class="contact-us-form__error" id="email-error" data-error></p>
                </div>

                <fieldset class="contact-us-form__fieldset" data-field>
                    <legend>Тип съёмки</legend>
                    <label class="contact-us-form__radio">
                        <input type="radio" name="shootType" value="documents" required aria-describedby="shootType-error">
                        Фото на документы
                    </label>
                    <label class="contact-us-form__radio">
                        <input type="radio" name="shootType" value="portrait">
                        Портретная съёмка
                    </label>
                    <label class="contact-us-form__radio">
                        <input type="radio" name="shootType" value="family">
                        Семейная фотосессия
                    </label>
                    <label class="contact-us-form__radio">
                        <input type="radio" name="shootType" value="restoration">
                        Реставрация фотографий
                    </label>
                    <p class="contact-us-form__error" id="shootType-error" data-error></p>
                </fieldset>

                <div class="contact-us-form__input-field" data-field>
                    <label for="shootDate">Желаемая дата съёмки</label>
                    <input
                        type="date"
                        id="shootDate"
                        name="shootDate"
                        required
                        aria-describedby="shootDate-error"
                        data-required-message="Выберите дату"
                    >
                    <p class="contact-us-form__error" id="shootDate-error" data-error></p>
                </div>

                <div class="contact-us-form__input-field" data-field>
                    <label for="question">Ваш вопрос</label>
                    <textarea
                    id="question"
                    name="question"
                    rows="5"
                    maxlength="1000"
                    aria-describedby="question-error"
                    ></textarea>
                    <p class="contact-us-form__error" id="question-error" data-error></p>
                </div>

                <button class="button button--full" type="submit">Отправить контакты</button>
                <button class="button button--full" type="reset">Очистить</button>
                <p class="contact-us-form__status" data-form-status role="status"></p>
                </form>

                <section class="contact-preview" data-contact-preview hidden>
                    <h3 class="contact-preview__title">Заявка прошла проверку</h3>
                    <p class="contact-preview__note">Ниже - данные, которые форма отправит на сервер.</p>
                    <pre class="contact-preview__json" data-contact-json></pre>
                </section>

            </div>
        </section>
        <?php else: ?>
            <section id="login-section" class="contacts">
                <div class="container">
                <h2 class="section-title">Вход в личный кабинет</h2>
                <p class="subtitle">
                    Чтобы задать вопрос, войдите в аккаунт.
                </p>
                <?php if ($error !== ''): ?>
                    <p class="error" role="alert"><?= escape($error) ?></p>
                <?php endif; ?>
                <form method="post" class="contact-us-form">
                    <input type="hidden" name="action" value="login">
                    <input type="hidden" name="csrf" value="<?= escape($csrf) ?>">
                    <label for="login">Логин
                        <input id="login" name="login" autocomplete="username" maxlength="32" required>
                    </label>
                    <label for="password">Пароль
                        <input id="password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
                    </label>
                    <button type="submit" class="button button--full">Войти</button>
                </form>
                </div>
            </section>
        <?php endif; ?>

    </main>
    <footer class="site-footer">
        <div class="container">
            <h2 class="section-title section-title--light">Контакты</h2>

            <address class="site-footer__address">
                <div class="footer-column">
                    <strong>Адрес:</strong><br>
                    Дом Быта, Красноармейская улица, 43, 2 этаж
                </div>

                <div class="footer-column">
                    <strong>Телефон:</strong><br>
                    +7 (902) 433-44-78
                </div>

                <div class="footer-column">
                    <strong>Электронная почта:</strong><br>
                    slavaandluda@mail.ru
                </div>

                <div class="footer-column">
                    <strong>Режим работы:</strong><br>
                    Пн - Пт: с 9:00 до 18:30<br>
                    Суббота: с 10:00 до 18:00<br>
                    Воскресенье: с 10:00 до 17:30
                </div>
            </address>
        </div>
    </footer>
    <button
        type="button"
        id="back-to-top"
        class="back-to-top"
        aria-label="Вернуться в начало страницы"
        hidden
    >
        <span aria-hidden="true">↑</span>
    </button>
    </body>
</html>
