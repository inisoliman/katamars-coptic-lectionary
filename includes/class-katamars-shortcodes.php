<?php
/**
 * Shortcode functionality.
 */
if ( ! class_exists( 'Katamars_Shortcodes' ) ) {
    
class Katamars_Shortcodes {

    /**
     * Register shortcodes.
     */
    public function register_shortcodes() {
        add_shortcode( 'katamars_today', array( $this, 'render_today_readings' ) );
        add_action( 'wp_head', array( $this, 'add_seo_meta_tags' ) );
    }

    /**
     * Enqueue styles for the shortcode output.
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'katamars-style',
            KATAMARS_PLUGIN_URL . 'assets/css/style.css',
            array(),
            KATAMARS_VERSION,
            'all'
        );
    }

    /**
     * Get the target timestamp based on request or current time.
     */
    private function get_target_timestamp() {
        $current_timestamp = current_time( 'timestamp' );
        if ( isset( $_GET['katamars_date'] ) && ! empty( $_GET['katamars_date'] ) ) {
            $selected_date = sanitize_text_field( $_GET['katamars_date'] );
            $current_timestamp = strtotime( $selected_date );
        }
        return $current_timestamp;
    }

    /**
     * Add SEO Meta Tags to wp_head.
     */
    public function add_seo_meta_tags() {
        // Only add if we are on a page/post (basic check)
        if ( ! is_singular() ) {
            return;
        }

        $timestamp = $this->get_target_timestamp();
        $date_calculator = new Katamars_Date();
        $coptic_date = $date_calculator->get_coptic_date( $timestamp );
        
        // Arabic Month Names for SEO
        $month_names_ar = array(
            1 => 'توت', 2 => 'بابة', 3 => 'هاتور', 4 => 'كيهك', 5 => 'طوبة', 6 => 'أمشير',
            7 => 'برمهات', 8 => 'برمودة', 9 => 'بشنس', 10 => 'بؤونة', 11 => 'أبيب', 12 => 'مسرى', 13 => 'النسيء'
        );
        $coptic_date_str = $coptic_date['coptic_day'] . ' ' . $month_names_ar[ $coptic_date['coptic_month'] ] . ' ' . $coptic_date['coptic_year'];
        
        $title = "القراءات اليومية القبطية - $coptic_date_str";
        $description = "قراءات القطمارس للكنيسة القبطية الأرثوذكسية ليوم $coptic_date_str. المزامير، الأناجيل، والسنكسار.";
        
        if ( ! empty( $coptic_date['feast_name'] ) ) {
            $title .= " - " . $coptic_date['feast_name'];
            $description .= " عيد " . $coptic_date['feast_name'] . ".";
        }

        echo '<meta name="description" content="' . esc_attr( $description ) . '" />' . "\n";
        echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
        echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
        echo '<meta property="og:type" content="article" />' . "\n";
        echo '<meta property="og:url" content="' . esc_url( get_permalink() ) . '" />' . "\n";
    }

    /**
     * Get Liturgical Intro and Conclusion.
     */
    private function get_liturgical_text( $type, $reference, $is_arabic ) {
        if ( ! $is_arabic ) {
            return array( 'intro' => '', 'conclusion' => '' );
        }

        $book_name = explode( ' ', $reference )[0]; // Rough extraction
        // Refine book name extraction for Arabic mapping
        if ( strpos( $reference, 'Matthew' ) !== false ) $evangelist = 'متى';
        elseif ( strpos( $reference, 'Mark' ) !== false ) $evangelist = 'مرقس';
        elseif ( strpos( $reference, 'Luke' ) !== false ) $evangelist = 'لوقا';
        elseif ( strpos( $reference, 'John' ) !== false ) $evangelist = 'يوحنا';
        else $evangelist = '';

        $intro = '';
        $conclusion = '';

        switch ( $type ) {
            case 'vespers_psalm':
            case 'matins_psalm':
            case 'liturgy_psalm':
                $intro = 'من مزامير وتراتيل أبينا داود النبي . بركاته علينا، آمين.';
                $conclusion = 'طوبى لمن يأتي باسم الرب. ربنا والهنا ، ومخلصنا وملكنا جميعاً ، يسوع المسيح ، ابن الله الحي الذي له المجد الدائم إلى الأبد. آمين.';
                break;

            case 'vespers_gospel':
            case 'matins_gospel':
            case 'liturgy_gospel':
                $intro = "قفوا بخوف أمام الله، وانصتوا لسماع الإنجيل المقدس.\nفصل شريف من بشارة معلمنا $evangelist الإنجيلي.\nبركته تكون مع جميعنا، آمين.";
                $conclusion = 'والمجد لله دائماً.';
                break;

            case 'pauline_epistle':
                $intro = "بولس، عبد يسوع المسيح، المدعوّ رسولاً، المُفرَز لإنجيل الله.\nالبولس، فصل من رسالة القديس بولس الرسول إلى $book_name.\nبركته تكون مع جميعنا، آمين.";
                $conclusion = 'نعمة ربنا يسوع المسيح فلتكن معكم ومعي، يا آبائي وأخوتي، آمين.';
                break;

            case 'catholic_epistle':
                $intro = "الكاثوليكون، فصل من رسالة معلمنا $book_name.\nبركته تكون مع جميعنا، آمين.";
                $conclusion = 'لا تحبوا العالم ولا الأشياء التي في العالم؛ لأن العالم يمضي وشهوته. أما الذي يصنع إرادة الله فيثبت إلى الأبد. آمين.';
                break;

            case 'acts':
                $intro = "الإبركسيس، فصل من اعمال آبائنأ الرسل الأطهار الحواريين المشمولين بنعمة الروح القدس،،\nبركتهم تكون معنا. آمين.";
                $conclusion = 'لم تزل كلمة الرب تنمو وتعتز وتثبت في كنيسة الله المقدسة. آمين.';
                break;
        }

        return array( 'intro' => nl2br( $intro ), 'conclusion' => $conclusion );
    }

    /**
     * Render today's readings shortcode.
     */
    public function render_today_readings( $atts ) {
        $atts = shortcode_atts( array(
            'lang' => 'ar', // Default to Arabic
        ), $atts );

        $is_arabic = ( $atts['lang'] === 'ar' );
        $dir = $is_arabic ? 'rtl' : 'ltr';

        $current_timestamp = $this->get_target_timestamp();

        // Get Coptic date
        $date_calculator = new Katamars_Date();
        $coptic_date = $date_calculator->get_coptic_date( $current_timestamp );
        
        // Format date based on language
        if ( $is_arabic ) {
            $month_names_ar = array(
                1 => 'توت', 2 => 'بابة', 3 => 'هاتور', 4 => 'كيهك', 5 => 'طوبة', 6 => 'أمشير',
                7 => 'برمهات', 8 => 'برمودة', 9 => 'بشنس', 10 => 'بؤونة', 11 => 'أبيب', 12 => 'مسرى', 13 => 'النسيء'
            );
            $coptic_date_str = $coptic_date['coptic_day'] . ' ' . $month_names_ar[ $coptic_date['coptic_month'] ] . ' ' . $coptic_date['coptic_year'];
            
            // Arabic Gregorian Date
            $months_ar = array(
                'January' => 'يناير', 'February' => 'فبراير', 'March' => 'مارس', 'April' => 'أبريل',
                'May' => 'مايو', 'June' => 'يونيو', 'July' => 'يوليو', 'August' => 'أغسطس',
                'September' => 'سبتمبر', 'October' => 'أكتوبر', 'November' => 'نوفمبر', 'December' => 'ديسمبر'
            );
            $day_names_ar = array(
                'Sunday' => 'الأحد', 'Monday' => 'الاثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء',
                'Thursday' => 'الخميس', 'Friday' => 'الجمعة', 'Saturday' => 'السبت'
            );
            $day_name = $day_names_ar[ date( 'l', $current_timestamp ) ];
            $greg_date_str = $day_name . ' ' . date( 'j', $current_timestamp ) . ' ' . $months_ar[ date( 'F', $current_timestamp ) ] . ' ' . date( 'Y', $current_timestamp );
        } else {
            $coptic_date_str = $coptic_date['formatted'];
            $greg_date_str = date( 'l, F j, Y', $current_timestamp );
        }

        // Get readings
        $query = new Katamars_Query();
        $readings = $query->get_readings( $coptic_date, $atts['lang'] );

        // Debug logging for readings count
        error_log( sprintf( 'Katamars Shortcode: Found %d reading types for date %s', count( $readings ), $coptic_date['formatted'] ) );
        if ( empty( $readings ) ) {
            error_log( 'Katamars Shortcode: Readings array is empty!' );
        } else {
            foreach ( $readings as $type => $data ) {
                error_log( sprintf( 'Katamars Shortcode: Reading Type: %s, Data Count: %d', $type, count( $data ) ) );
            }
        }
        
        // Get Synaxarium
        $synaxarium = new Katamars_Synaxarium();
        $synax_content = $synaxarium->get_synaxarium( $coptic_date, $atts['lang'] );

        // Translations
        $translations = array(
            'Daily Readings' => 'القراءات اليومية',
            'Synaxarium' => 'السنكسار',
            'vespers_psalm' => 'مزمور العشية',
            'vespers_gospel' => 'إنجيل العشية',
            'matins_psalm' => 'مزمور باكر',
            'matins_gospel' => 'إنجيل باكر',
            'pauline_epistle' => 'البولس',
            'catholic_epistle' => 'الكاثوليكون',
            'acts' => 'الإبركسيس',
            'liturgy_psalm' => 'مزمور القداس',
            'liturgy_gospel' => 'إنجيل القداس',
            'prophecy' => 'النبوة',
        );

        // Book Name Translations
        $book_translations = array(
            'Psalms' => 'المزامير',
            'Matthew' => 'إنجيل متى',
            'Mark' => 'إنجيل مرقس',
            'Luke' => 'إنجيل لوقا',
            'John' => 'إنجيل يوحنا',
            'Acts' => 'أعمال الرسل',
            'Romans' => 'رومية',
            '1 Corinthians' => 'كورنثوس الأولى',
            '2 Corinthians' => 'كورنثوس الثانية',
            'Galatians' => 'غلاطية',
            'Ephesians' => 'أفسس',
            'Philippians' => 'فيلبي',
            'Colossians' => 'كولوسي',
            '1 Thessalonians' => 'تسالونيكي الأولى',
            '2 Thessalonians' => 'تسالونيكي الثانية',
            '1 Timothy' => 'تيموثاوس الأولى',
            '2 Timothy' => 'تيموثاوس الثانية',
            'Titus' => 'تيطس',
            'Philemon' => 'فليمون',
            'Hebrews' => 'العبرانيين',
            'James' => 'يعقوب',
            '1 Peter' => 'بطرس الأولى',
            '2 Peter' => 'بطرس الثانية',
            '1 John' => 'يوحنا الأولى',
            '2 John' => 'يوحنا الثانية',
            '3 John' => 'يوحنا الثالثة',
            'Jude' => 'يهوذا',
            'Revelation' => 'سفر الرؤيا',
            'Genesis' => 'التكوين',
            'Exodus' => 'الخروج',
            'Leviticus' => 'اللاويين',
            'Numbers' => 'العدد',
            'Deuteronomy' => 'التثنية',
            'Isaiah' => 'إشعياء',
            'Jeremiah' => 'إرميا',
            'Ezekiel' => 'حزقيال',
            'Daniel' => 'دانيال',
            'Joel' => 'يوئيل',
            'Amos' => 'عاموس',
            'Jonah' => 'يونان',
            'Micah' => 'ميخا',
            'Zechariah' => 'زكريا',
            'Malachi' => 'ملاخي',
            'Proverbs' => 'الأمثال',
            'Wisdom' => 'الحكمة',
            'Sirach' => 'يشوع بن سيراخ',
            'Job' => 'أيوب',
        );

        // JSON-LD Schema
        $schema_data = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => "القراءات اليومية القبطية - $coptic_date_str",
            'description' => "قراءات القطمارس للكنيسة القبطية الأرثوذكسية ليوم $coptic_date_str.",
            'datePublished' => date( 'Y-m-d', $current_timestamp ),
            'inLanguage' => $is_arabic ? 'ar' : 'en',
            'mainEntity' => array(
                '@type' => 'Article',
                'headline' => "قراءات $coptic_date_str",
                'articleBody' => 'Daily readings content including Psalms, Gospels, and Synaxarium.',
            )
        );

        // Build output
        ob_start();
        ?>
        <!-- JSON-LD Schema for AI and SEO -->
        <script type="application/ld+json">
        <?php echo json_encode( $schema_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ); ?>
        </script>

        <div class="katamars-container" dir="<?php echo esc_attr( $dir ); ?>" lang="<?php echo esc_attr( $atts['lang'] ); ?>">
            
            <!-- Date Picker Form -->
            <form method="get" class="katamars-date-form">
                <label for="katamars_date"><?php echo $is_arabic ? 'اختر تاريخ:' : 'Select Date:'; ?></label>
                <input type="date" id="katamars_date" name="katamars_date" value="<?php echo date( 'Y-m-d', $current_timestamp ); ?>">
                <button type="submit"><?php echo $is_arabic ? 'عرض' : 'Show'; ?></button>
            </form>

            <div class="katamars-header">
                <h2><?php echo esc_html( $greg_date_str ); ?></h2>
                <p class="katamars-gregorian"><?php echo esc_html( $coptic_date_str ); ?></p>
            </div>

            <?php if ( ! empty( $coptic_date['feast_name'] ) ) : ?>
                <div class="katamars-feast">
                    <h3><?php echo esc_html( $coptic_date['feast_name'] ); ?></h3>
                </div>
            <?php endif; ?>

            <div class="katamars-readings">
                
                <?php 
                // Extract metadata
                $day_name = isset( $readings['day_name'] ) ? $readings['day_name'] : '';
                $season = isset( $readings['season'] ) ? $readings['season'] : '';
                $day_tune = isset( $readings['day_tune'] ) ? $readings['day_tune'] : '';

                // Display Occasion/Feast Name
                if ( ! empty( $day_name ) ) {
                    echo '<div class="katamars-occasion" style="text-align:center; margin-bottom:20px;">';
                    echo '<h3 style="color:#8b0000;">' . esc_html( $day_name ) . '</h3>';
                    if ( ! empty( $season ) ) {
                        echo '<span class="katamars-season" style="font-weight:bold;">' . esc_html( $season ) . '</span>';
                    }
                    if ( ! empty( $day_tune ) ) {
                        echo ' | <span class="katamars-tune">' . esc_html( $day_tune ) . '</span>';
                    }
                    echo '</div>';
                }

                $current_service = '';
                foreach ( $readings as $reading_type => $reading_data ) : 
                    // Skip metadata keys
                    if ( in_array( $reading_type, array( 'day_name', 'season', 'day_tune' ) ) ) {
                        continue;
                    }

                    if ( empty( $reading_data ) ) continue;

                    // Determine Service Header
                    $service_header = '';
                    if ( strpos( $reading_type, 'vespers' ) !== false ) {
                        $service_header = 'العشية';
                    } elseif ( strpos( $reading_type, 'matins' ) !== false ) {
                        $service_header = 'باكر';
                    } elseif ( in_array( $reading_type, array( 'pauline_epistle', 'catholic_epistle', 'acts', 'liturgy_psalm', 'liturgy_gospel' ) ) ) {
                        $service_header = 'القداس الإلهي';
                    }

                    // Show Service Header if changed
                    if ( $service_header && $service_header !== $current_service && $is_arabic ) {
                        echo '<h3 class="katamars-service-header">' . esc_html( $service_header ) . '</h3>';
                        $current_service = $service_header;
                    }
                ?>
                    <div class="katamars-reading-section">
                        <h4>
                            <?php 
                            if ( $is_arabic && isset( $translations[ $reading_type ] ) ) {
                                echo esc_html( $translations[ $reading_type ] );
                            } else {
                                echo esc_html( ucfirst( str_replace( '_', ' ', $reading_type ) ) );
                            }
                            ?>
                        </h4>
                        
                        <?php foreach ( $reading_data as $reading ) : 
                            $liturgy = $this->get_liturgical_text( $reading_type, $reading['reference'], $is_arabic );
                        ?>
                            <div class="katamars-reading">
                                <?php if ( $liturgy['intro'] ) : ?>
                                    <div class="katamars-intro"><?php echo $liturgy['intro']; ?></div>
                                <?php endif; ?>

                                <p class="katamars-reference">
                                    <?php 
                                    $ref_display = $reading['reference'];
                                    if ( $is_arabic ) {
                                        foreach ( $book_translations as $en => $ar ) {
                                            $ref_display = str_replace( $en, $ar, $ref_display );
                                        }
                                    }
                                    echo esc_html( $ref_display ); 
                                    ?>
                                </p>
                                <div class="katamars-text"><?php echo wp_kses_post( $reading['text'] ); ?></div>
                                
                                <?php if ( $liturgy['conclusion'] ) : ?>
                                    <div class="katamars-conclusion"><?php echo esc_html( $liturgy['conclusion'] ); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ( ! empty( $synax_content ) ) : ?>
                <div class="katamars-synaxarium">
                    <h3><?php echo $is_arabic ? $translations['Synaxarium'] : 'Synaxarium'; ?></h3>
                    <div class="katamars-synax-content">
                        <?php echo wp_kses_post( $synax_content ); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
            'liturgy_psalm' => 'مزمور القداس',
            'liturgy_gospel' => 'إنجيل القداس',
            'prophecy' => 'النبوة',
        );

        // Book Name Translations
        $book_translations = array(
            'Psalms' => 'المزامير',
            'Matthew' => 'إنجيل متى',
            'Mark' => 'إنجيل مرقس',
            'Luke' => 'إنجيل لوقا',
            'John' => 'إنجيل يوحنا',
            'Acts' => 'أعمال الرسل',
            'Romans' => 'رومية',
            '1 Corinthians' => 'كورنثوس الأولى',
            '2 Corinthians' => 'كورنثوس الثانية',
            'Galatians' => 'غلاطية',
            'Ephesians' => 'أفسس',
            'Philippians' => 'فيلبي',
            'Colossians' => 'كولوسي',
            '1 Thessalonians' => 'تسالونيكي الأولى',
            '2 Thessalonians' => 'تسالونيكي الثانية',
            '1 Timothy' => 'تيموثاوس الأولى',
            '2 Timothy' => 'تيموثاوس الثانية',
            'Titus' => 'تيطس',
            'Philemon' => 'فليمون',
            'Hebrews' => 'العبرانيين',
            'James' => 'يعقوب',
            '1 Peter' => 'بطرس الأولى',
            '2 Peter' => 'بطرس الثانية',
            '1 John' => 'يوحنا الأولى',
            '2 John' => 'يوحنا الثانية',
            '3 John' => 'يوحنا الثالثة',
            'Jude' => 'يهوذا',
            'Revelation' => 'سفر الرؤيا',
            'Genesis' => 'التكوين',
            'Exodus' => 'الخروج',
            'Leviticus' => 'اللاويين',
            'Numbers' => 'العدد',
            'Deuteronomy' => 'التثنية',
            'Isaiah' => 'إشعياء',
            'Jeremiah' => 'إرميا',
            'Ezekiel' => 'حزقيال',
            'Daniel' => 'دانيال',
            'Joel' => 'يوئيل',
            'Amos' => 'عاموس',
            'Jonah' => 'يونان',
            'Micah' => 'ميخا',
            'Zechariah' => 'زكريا',
            'Malachi' => 'ملاخي',
            'Proverbs' => 'الأمثال',
            'Wisdom' => 'الحكمة',
            'Sirach' => 'يشوع بن سيراخ',
            'Job' => 'أيوب',
        );

        // JSON-LD Schema
        $schema_data = array(
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => "القراءات اليومية القبطية - $coptic_date_str",
            'description' => "قراءات القطمارس للكنيسة القبطية الأرثوذكسية ليوم $coptic_date_str.",
            'datePublished' => date( 'Y-m-d', $current_timestamp ),
            'inLanguage' => $is_arabic ? 'ar' : 'en',
            'mainEntity' => array(
                '@type' => 'Article',
                'headline' => "قراءات $coptic_date_str",
                'articleBody' => 'Daily readings content including Psalms, Gospels, and Synaxarium.',
            )
        );

        // Build output
        ob_start();
        ?>
        <!-- JSON-LD Schema for AI and SEO -->
        <script type="application/ld+json">
        <?php echo json_encode( $schema_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT ); ?>
        </script>

        <div class="katamars-container" dir="<?php echo esc_attr( $dir ); ?>" lang="<?php echo esc_attr( $atts['lang'] ); ?>">
            
            <!-- Date Picker Form -->
            <form method="get" class="katamars-date-form">
                <label for="katamars_date"><?php echo $is_arabic ? 'اختر تاريخ:' : 'Select Date:'; ?></label>
                <input type="date" id="katamars_date" name="katamars_date" value="<?php echo date( 'Y-m-d', $current_timestamp ); ?>">
                <button type="submit"><?php echo $is_arabic ? 'عرض' : 'Show'; ?></button>
            </form>

            <div class="katamars-header">
                <h2><?php echo esc_html( $greg_date_str ); ?></h2>
                <p class="katamars-gregorian"><?php echo esc_html( $coptic_date_str ); ?></p>
            </div>

            <?php if ( ! empty( $coptic_date['feast_name'] ) ) : ?>
                <div class="katamars-feast">
                    <h3><?php echo esc_html( $coptic_date['feast_name'] ); ?></h3>
                </div>
            <?php endif; ?>

            <div class="katamars-readings">
                
                <?php 
                // Extract metadata
                $day_name = isset( $readings['day_name'] ) ? $readings['day_name'] : '';
                $season = isset( $readings['season'] ) ? $readings['season'] : '';
                $day_tune = isset( $readings['day_tune'] ) ? $readings['day_tune'] : '';

                // Display Occasion/Feast Name
                if ( ! empty( $day_name ) ) {
                    echo '<div class="katamars-occasion" style="text-align:center; margin-bottom:20px;">';
                    echo '<h3 style="color:#8b0000;">' . esc_html( $day_name ) . '</h3>';
                    if ( ! empty( $season ) ) {
                        echo '<span class="katamars-season" style="font-weight:bold;">' . esc_html( $season ) . '</span>';
                    }
                    if ( ! empty( $day_tune ) ) {
                        echo ' | <span class="katamars-tune">' . esc_html( $day_tune ) . '</span>';
                    }
                    echo '</div>';
                }

                $current_service = '';
                foreach ( $readings as $reading_type => $reading_data ) : 
                    // Skip metadata keys
                    if ( in_array( $reading_type, array( 'day_name', 'season', 'day_tune' ) ) ) {
                        continue;
                    }

                    if ( empty( $reading_data ) ) continue;

                    // Determine Service Header
                    $service_header = '';
                    if ( strpos( $reading_type, 'vespers' ) !== false ) {
                        $service_header = 'العشية';
                    } elseif ( strpos( $reading_type, 'matins' ) !== false ) {
                        $service_header = 'باكر';
                    } elseif ( in_array( $reading_type, array( 'pauline_epistle', 'catholic_epistle', 'acts', 'liturgy_psalm', 'liturgy_gospel' ) ) ) {
                        $service_header = 'القداس الإلهي';
                    }

                    // Show Service Header if changed
                    if ( $service_header && $service_header !== $current_service && $is_arabic ) {
                        echo '<h3 class="katamars-service-header">' . esc_html( $service_header ) . '</h3>';
                        $current_service = $service_header;
                    }
                ?>
                    <div class="katamars-reading-section">
                        <h4>
                            <?php 
                            if ( $is_arabic && isset( $translations[ $reading_type ] ) ) {
                                echo esc_html( $translations[ $reading_type ] );
                            } else {
                                echo esc_html( ucfirst( str_replace( '_', ' ', $reading_type ) ) );
                            }
                            ?>
                        </h4>
                        
                        <?php foreach ( $reading_data as $reading ) : 
                            $liturgy = $this->get_liturgical_text( $reading_type, $reading['reference'], $is_arabic );
                        ?>
                            <div class="katamars-reading">
                                <?php if ( $liturgy['intro'] ) : ?>
                                    <div class="katamars-intro"><?php echo $liturgy['intro']; ?></div>
                                <?php endif; ?>

                                <p class="katamars-reference">
                                    <?php 
                                    $ref_display = $reading['reference'];
                                    if ( $is_arabic ) {
                                        foreach ( $book_translations as $en => $ar ) {
                                            $ref_display = str_replace( $en, $ar, $ref_display );
                                        }
                                    }
                                    echo esc_html( $ref_display ); 
                                    ?>
                                </p>
                                <div class="katamars-text"><?php echo wp_kses_post( $reading['text'] ); ?></div>
                                
                                <?php if ( $liturgy['conclusion'] ) : ?>
                                    <div class="katamars-conclusion"><?php echo esc_html( $liturgy['conclusion'] ); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ( ! empty( $synax_content ) ) : ?>
                <div class="katamars-synaxarium">
                    <h3><?php echo $is_arabic ? $translations['Synaxarium'] : 'Synaxarium'; ?></h3>
                    <div class="katamars-synax-content">
                        <?php echo wp_kses_post( $synax_content ); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Add query variables.
     */
    public function add_query_vars( $vars ) {
        $vars[] = 'katamars_date';
        return $vars;
    }

    /**
     * Add rewrite rules.
     */
    public function add_rewrite_rules() {
        add_rewrite_rule( '^readings/([0-9]{4}-[0-9]{2}-[0-9]{2})/?', 'index.php?pagename=readings&katamars_date=$matches[1]', 'top' );
    }

    /**
     * Dynamic Page Title.
     */
    public function dynamic_page_title( $title ) {
        if ( get_query_var( 'katamars_date' ) ) {
            $date_str = get_query_var( 'katamars_date' );
            $timestamp = strtotime( $date_str );
            
            if ( $timestamp ) {
                $date_calc = new Katamars_Date();
                $coptic_date = $date_calc->get_coptic_date( $timestamp );
                
                // Arabic Month Names
                $month_names_ar = array(
                    1 => 'توت', 2 => 'بابة', 3 => 'هاتور', 4 => 'كيهك', 5 => 'طوبة', 6 => 'أمشير',
                    7 => 'برمهات', 8 => 'برمودة', 9 => 'بشنس', 10 => 'بؤونة', 11 => 'أبيب', 12 => 'مسرى', 13 => 'النسيء'
                );

                // Arabic Day Names
                $day_names_ar = array(
                    'Sunday' => 'الأحد', 'Monday' => 'الاثنين', 'Tuesday' => 'الثلاثاء', 'Wednesday' => 'الأربعاء',
                    'Thursday' => 'الخميس', 'Friday' => 'الجمعة', 'Saturday' => 'السبت'
                );

                $day_name = $day_names_ar[ date( 'l', $timestamp ) ];
                $greg_date = date( 'd-m-Y', $timestamp );
                $coptic_str = $coptic_date['coptic_day'] . ' ' . $month_names_ar[ $coptic_date['coptic_month'] ] . ' ' . $coptic_date['coptic_year'];
                
                // Format: قراءات يوم الأحد 23-11-2025 قبطي 14 هاتور 1742
                $new_title = "قراءات يوم $day_name $greg_date قبطي $coptic_str";
                
                // If title is an array (wp_title filter sometimes), return string
                return $new_title;
            }
        }
        return $title;
    }

} // End Class

} // End if class_exists check
