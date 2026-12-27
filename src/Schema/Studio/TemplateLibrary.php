<?php
/**
 * Ready-made Schema Studio templates (3.2).
 *
 * Every template maps Schema.org properties to real values of the page it is printed on (title,
 * description, image, dates, author, publisher) and to clearly named custom fields for the details
 * WordPress does not know (an ISBN, a start date, a price). Nothing here is sample text: a property
 * without a value is left out, and a template whose required values are empty is not printed at all.
 *
 * All templates ship switched off. Categories only group them in the Studio.
 *
 * @package PublishRankSEO
 */

namespace PublishRankSEO\Schema\Studio;

defined( 'ABSPATH' ) || exit;

final class TemplateLibrary {

	/** @return array<string,string> category id => label */
	public static function categories() {
		return array(
			'articles'  => __( 'Articles & news', 'publishrank' ),
			'website'   => __( 'Website & pages', 'publishrank' ),
			'business'  => __( 'Organizations & businesses', 'publishrank' ),
			'people'    => __( 'People', 'publishrank' ),
			'products'  => __( 'Products & offers', 'publishrank' ),
			'services'  => __( 'Services', 'publishrank' ),
			'events'    => __( 'Events', 'publishrank' ),
			'education' => __( 'Education', 'publishrank' ),
			'health'    => __( 'Health', 'publishrank' ),
			'food'      => __( 'Recipes & food', 'publishrank' ),
			'media'     => __( 'Video, audio & images', 'publishrank' ),
			'books'     => __( 'Books & publications', 'publishrank' ),
			'software'  => __( 'Software & apps', 'publishrank' ),
			'podcasts'  => __( 'Podcasts & music', 'publishrank' ),
			'jobs'      => __( 'Jobs', 'publishrank' ),
			'places'    => __( 'Places & travel', 'publishrank' ),
			'reviews'   => __( 'Reviews & fact checks', 'publishrank' ),
			'creative'  => __( 'Other creative works', 'publishrank' ),
			'custom'    => __( 'My templates', 'publishrank' ),
		);
	}

	/** @return array<string,array{name:string,description:string,type:string,category:string,conditions:array,properties:array,extra:array}> */
	public static function templates() {
		static $out = null;
		if ( null !== $out ) {
			return $out;
		}
		$p    = array( Templates::class, 'p' );
		$m    = static function ( $name, $key, $extra = array() ) use ( $p ) {
			return $p( $name, 'dynamic', 'meta:' . $key, $extra );
		};
		$req  = array( 'required' => true );
		$name = $p( 'name', 'dynamic', 'post.title', $req );
		$desc = $p( 'description', 'dynamic', 'post.description' );
		$url  = $p( 'url', 'dynamic', 'post.canonical' );
		$img  = $p( 'image', 'dynamic', 'post.featured_image' );
		$lang = $p( 'inLanguage', 'dynamic', 'post.language' );
		$pub  = $p( 'datePublished', 'dynamic', 'post.date_published' );
		$mod  = $p( 'dateModified', 'dynamic', 'post.date_modified' );
		$org  = $p( 'publisher', 'ref', 'ref.organization' );
		$auth = $p( 'author', 'ref', 'ref.author' );
		$addr = $p(
			'address',
			'object',
			'PostalAddress',
			array( 'props' => array( $m( 'streetAddress', 'street_address' ), $m( 'addressLocality', 'city' ), $m( 'addressRegion', 'region' ), $m( 'postalCode', 'postal_code' ), $m( 'addressCountry', 'country' ) ) )
		);
		$offer = $p(
			'offers',
			'object',
			'Offer',
			array( 'props' => array( $m( 'price', 'price', array( 'required' => true, 'format' => 'number' ) ), $m( 'priceCurrency', 'currency', $req ), $m( 'availability', 'availability', array( 'format' => 'enum' ) ), $p( 'url', 'dynamic', 'post.canonical' ) ) )
		);
		$article = array(
			$p( 'headline', 'dynamic', 'post.title', $req ),
			$desc,
			$p( 'image', 'dynamic', 'post.images', array( 'fallback' => '{{post.featured_image}}' ) ),
			$pub,
			$mod,
			$auth,
			$org,
			$p( 'mainEntityOfPage', 'ref', 'ref.webpage' ),
			$p( 'articleSection', 'dynamic', 'post.primary_category' ),
			$p( 'keywords', 'dynamic', 'post.tags' ),
			$p( 'wordCount', 'dynamic', 'post.word_count', array( 'format' => 'integer' ) ),
			$lang,
		);
		$posts = Templates::cond( array( 'post' ) );
		$none  = Templates::cond( array() );
		$as_article = array( 'replace_article' => true );
		$page_type  = array( 'mode' => 'merge', 'main_entity' => false, 'replace_article' => false );
		$place_props = array( $name, $desc, $img, $url, $m( 'telephone', 'telephone' ), $addr, $p( 'geo', 'object', 'GeoCoordinates', array( 'props' => array( $m( 'latitude', 'latitude', array( 'required' => true, 'format' => 'number' ) ), $m( 'longitude', 'longitude', array( 'required' => true, 'format' => 'number' ) ) ) ) ) );
		$event_props = array( $name, $desc, $img, $m( 'startDate', 'event_start', $req ), $m( 'endDate', 'event_end' ), $m( 'eventStatus', 'event_status', array( 'format' => 'enum' ) ), $m( 'eventAttendanceMode', 'event_attendance_mode', array( 'format' => 'enum' ) ), $p( 'location', 'object', 'Place', array( 'props' => array( $m( 'name', 'venue_name', $req ), $addr ) ) ), $p( 'organizer', 'ref', 'ref.organization' ), $offer );
		$software    = array( $name, $desc, $img, $url, $m( 'operatingSystem', 'operating_system' ), $m( 'applicationCategory', 'application_category' ), $m( 'softwareVersion', 'software_version' ), $m( 'downloadUrl', 'download_url', array( 'format' => 'url' ) ), $offer, $org );

		$defs = array(
			/* ---------------- Articles & news ---------------- */
			'news-article'        => array( __( 'News article', 'publishrank' ), __( 'A complete NewsArticle for news posts: headline, images, dates, author, publisher and section.', 'publishrank' ), 'NewsArticle', 'articles', $posts, $article, $as_article ),
			'blog-post'           => array( __( 'Blog post', 'publishrank' ), __( 'A BlogPosting for personal and company blogs.', 'publishrank' ), 'BlogPosting', 'articles', $posts, $article, $as_article ),
			'opinion-article'     => array( __( 'Opinion piece', 'publishrank' ), __( 'Marks columns and editorials as OpinionNewsArticle so readers and search engines can tell opinion from reporting.', 'publishrank' ), 'OpinionNewsArticle', 'articles', $none, $article, $as_article ),
			'analysis-article'    => array( __( 'Analysis', 'publishrank' ), __( 'An AnalysisNewsArticle for explanatory and interpretive journalism.', 'publishrank' ), 'AnalysisNewsArticle', 'articles', $none, $article, $as_article ),
			'review-article'      => array( __( 'Review article', 'publishrank' ), __( 'A ReviewNewsArticle for critics\' reviews published as articles.', 'publishrank' ), 'ReviewNewsArticle', 'articles', $none, array_merge( $article, array( $p( 'itemReviewed', 'object', 'Thing', array( 'required' => true, 'props' => array( $m( 'name', 'reviewed_item', $req ) ) ) ) ) ), $as_article ),
			'tech-article'        => array( __( 'Technical article', 'publishrank' ), __( 'A TechArticle for tutorials, documentation and how-to guides with a skill level.', 'publishrank' ), 'TechArticle', 'articles', $none, array_merge( $article, array( $m( 'proficiencyLevel', 'proficiency_level' ), $m( 'dependencies', 'dependencies' ) ) ), $as_article ),
			'scholarly-article'   => array( __( 'Scholarly article', 'publishrank' ), __( 'A ScholarlyArticle for research papers and academic writing.', 'publishrank' ), 'ScholarlyArticle', 'articles', $none, array_merge( $article, array( $m( 'abstract', 'abstract' ), $m( 'sameAs', 'doi_url', array( 'format' => 'url' ) ) ) ), $as_article ),
			'report'              => array( __( 'Report', 'publishrank' ), __( 'A Report published by an organization, with its report number.', 'publishrank' ), 'Report', 'articles', $none, array_merge( $article, array( $m( 'reportNumber', 'report_number' ) ) ), $as_article ),
			'satirical-article'   => array( __( 'Satire', 'publishrank' ), __( 'Labels humour and satire as SatiricalArticle so it is not mistaken for news.', 'publishrank' ), 'SatiricalArticle', 'articles', $none, $article, $as_article ),
			'forum-post'          => array( __( 'Forum or community post', 'publishrank' ), __( 'A DiscussionForumPosting for user discussions and community threads.', 'publishrank' ), 'DiscussionForumPosting', 'articles', $none, array( $p( 'headline', 'dynamic', 'post.title', $req ), $p( 'text', 'dynamic', 'post.content_text', $req ), $url, $pub, $mod, $p( 'author', 'dynamic', 'post.author_person', $req ), $p( 'commentCount', 'dynamic', 'post.comment_count', array( 'format' => 'integer' ) ) ), $as_article ),

			/* ---------------- Website & pages ---------------- */
			'about-page'          => array( __( 'About page', 'publishrank' ), __( 'Marks your About page as AboutPage and connects it to your organization.', 'publishrank' ), 'AboutPage', 'website', $none, array( $p( 'about', 'ref', 'ref.organization' ), $p( 'mainEntity', 'ref', 'ref.organization' ) ), $page_type ),
			'contact-page'        => array( __( 'Contact page', 'publishrank' ), __( 'Marks your Contact page as ContactPage and connects it to your organization.', 'publishrank' ), 'ContactPage', 'website', $none, array( $p( 'about', 'ref', 'ref.organization' ), $p( 'mainEntity', 'ref', 'ref.organization' ) ), $page_type ),
			'collection-page'     => array( __( 'Category or tag archive', 'publishrank' ), __( 'Describes a category or tag archive as a CollectionPage with its name and description.', 'publishrank' ), 'CollectionPage', 'website', Templates::cond( array(), array( 'archives' => array( 'category', 'post_tag' ) ) ), array( $p( 'name', 'dynamic', 'term.name', $req ), $p( 'description', 'dynamic', 'term.description' ), $p( 'url', 'dynamic', 'term.url' ), $p( 'isPartOf', 'ref', 'ref.website' ) ), $page_type ),
			'checkout-page'       => array( __( 'Checkout page', 'publishrank' ), __( 'Marks a checkout page as CheckoutPage.', 'publishrank' ), 'CheckoutPage', 'website', $none, array( $p( 'isPartOf', 'ref', 'ref.website' ) ), $page_type ),
			'image-gallery'       => array( __( 'Gallery page', 'publishrank' ), __( 'Marks a photo gallery page as ImageGallery, part of your website.', 'publishrank' ), 'ImageGallery', 'website', $none, array( $p( 'isPartOf', 'ref', 'ref.website' ), $p( 'image', 'dynamic', 'post.images' ) ), $page_type ),

			/* ---------------- Organizations & businesses ---------------- */
			'organization-profile' => array( __( 'Organization details', 'publishrank' ), __( 'Adds legal name, founding date, email and phone to the Organization on your homepage.', 'publishrank' ), 'Organization', 'business', Templates::cond( array(), array( 'front' => true ) ), array( $p( 'sameAs', 'dynamic', 'org.same_as' ), $p( 'logo', 'dynamic', 'org.logo' ), $p( 'email', 'dynamic', 'local.email' ), $p( 'telephone', 'dynamic', 'local.telephone' ) ), array( 'mode' => 'merge', 'main_entity' => false, 'replace_article' => false ) ),
			'restaurant'          => array( __( 'Restaurant', 'publishrank' ), __( 'A Restaurant page with cuisine, menu, price range and address.', 'publishrank' ), 'Restaurant', 'business', $none, array_merge( $place_props, array( $m( 'servesCuisine', 'cuisine' ), $m( 'hasMenu', 'menu_url', array( 'format' => 'url' ) ), $m( 'priceRange', 'price_range' ), $m( 'acceptsReservations', 'accepts_reservations' ) ) ), array() ),
			'hotel'               => array( __( 'Hotel or lodging', 'publishrank' ), __( 'A Hotel page with address, check-in and check-out times and star rating.', 'publishrank' ), 'Hotel', 'business', $none, array_merge( $place_props, array( $m( 'checkinTime', 'checkin_time' ), $m( 'checkoutTime', 'checkout_time' ), $m( 'priceRange', 'price_range' ), $p( 'starRating', 'object', 'Rating', array( 'props' => array( $m( 'ratingValue', 'star_rating', array( 'required' => true, 'format' => 'number' ) ) ) ) ) ) ), array() ),
			'store'               => array( __( 'Shop or branch page', 'publishrank' ), __( 'A Store for one shop or branch, with address, phone and opening hours text.', 'publishrank' ), 'Store', 'business', $none, array_merge( $place_props, array( $m( 'openingHours', 'opening_hours' ), $m( 'priceRange', 'price_range' ), $p( 'parentOrganization', 'ref', 'ref.organization' ) ) ), array() ),
			'real-estate-listing' => array( __( 'Property listing', 'publishrank' ), __( 'A RealEstateListing for homes and commercial property for sale or rent.', 'publishrank' ), 'RealEstateListing', 'business', $none, array( $name, $desc, $url, $img, $p( 'datePosted', 'dynamic', 'post.date_published', array( 'format' => 'date' ) ), $offer ), array() ),
			'ngo'                 => array( __( 'Charity or non-profit', 'publishrank' ), __( 'An NGO profile page with mission, area served and non-profit status.', 'publishrank' ), 'NGO', 'business', $none, array( $name, $desc, $url, $img, $m( 'areaServed', 'area_served' ), $m( 'nonprofitStatus', 'nonprofit_status', array( 'format' => 'enum' ) ), $m( 'email', 'email' ), $m( 'telephone', 'telephone' ), $addr ), array() ),

			/* ---------------- People ---------------- */
			'person-profile'      => array( __( 'Person or team member', 'publishrank' ), __( 'A Person for staff, author and speaker pages: job title, employer and profiles.', 'publishrank' ), 'Person', 'people', $none, array( $name, $desc, $img, $url, $m( 'jobTitle', 'job_title' ), $p( 'worksFor', 'ref', 'ref.organization' ), $m( 'email', 'email' ), $m( 'sameAs', 'profile_urls', array( 'format' => 'lines' ) ), $m( 'alumniOf', 'alumni_of' ), $m( 'knowsAbout', 'knows_about', array( 'format' => 'lines' ) ) ), array( 'replace_article' => true ) ),

			/* ---------------- Products & offers ---------------- */
			'product'             => array( __( 'Product', 'publishrank' ), __( 'A Product with price, currency, availability, brand and SKU from custom fields (for sites without WooCommerce).', 'publishrank' ), 'Product', 'products', $none, array( $name, $desc, $img, $m( 'sku', 'sku' ), $m( 'gtin', 'gtin' ), $m( 'mpn', 'mpn' ), $p( 'brand', 'object', 'Brand', array( 'props' => array( $m( 'name', 'brand', $req ) ) ) ), $offer ), array() ),
			'vehicle'             => array( __( 'Car or vehicle', 'publishrank' ), __( 'A Car listing with model, year, mileage, fuel type and price.', 'publishrank' ), 'Car', 'products', $none, array( $name, $desc, $img, $p( 'brand', 'object', 'Brand', array( 'props' => array( $m( 'name', 'brand', $req ) ) ) ), $m( 'model', 'model' ), $m( 'vehicleModelDate', 'model_year' ), $m( 'vehicleIdentificationNumber', 'vin' ), $m( 'fuelType', 'fuel_type' ), $m( 'vehicleTransmission', 'transmission' ), $m( 'color', 'color' ), $p( 'mileageFromOdometer', 'object', 'QuantitativeValue', array( 'props' => array( $m( 'value', 'mileage', array( 'required' => true, 'format' => 'number' ) ), $m( 'unitCode', 'mileage_unit' ) ) ) ), $offer ), array() ),

			/* ---------------- Services ---------------- */
			'professional-service' => array( __( 'Service with price', 'publishrank' ), __( 'A Service your business offers, with service type, area served and an optional price.', 'publishrank' ), 'Service', 'services', $none, array( $name, $desc, $url, $img, $m( 'serviceType', 'service_type' ), $m( 'areaServed', 'area_served' ), $p( 'provider', 'ref', 'ref.organization' ), $offer ), array() ),
			'financial-product'   => array( __( 'Financial product', 'publishrank' ), __( 'A FinancialProduct such as an account, loan or insurance, with fees and interest rate.', 'publishrank' ), 'FinancialProduct', 'services', $none, array( $name, $desc, $url, $m( 'feesAndCommissionsSpecification', 'fees' ), $m( 'interestRate', 'interest_rate', array( 'format' => 'number' ) ), $p( 'provider', 'ref', 'ref.organization' ) ), array() ),

			/* ---------------- Events ---------------- */
			'music-event'         => array( __( 'Concert or music event', 'publishrank' ), __( 'A MusicEvent with date, venue, performer and tickets.', 'publishrank' ), 'MusicEvent', 'events', $none, array_merge( $event_props, array( $p( 'performer', 'object', 'MusicGroup', array( 'props' => array( $m( 'name', 'performer', $req ) ) ) ) ) ), array() ),
			'business-event'      => array( __( 'Conference or business event', 'publishrank' ), __( 'A BusinessEvent for conferences, trade shows and meetups.', 'publishrank' ), 'BusinessEvent', 'events', $none, $event_props, array() ),
			'education-event'     => array( __( 'Class, workshop or webinar', 'publishrank' ), __( 'An EducationEvent for classes, workshops and webinars.', 'publishrank' ), 'EducationEvent', 'events', $none, $event_props, array() ),
			'sports-event'        => array( __( 'Sports event', 'publishrank' ), __( 'A SportsEvent with date, venue and the two competitors.', 'publishrank' ), 'SportsEvent', 'events', $none, array_merge( $event_props, array( $p( 'homeTeam', 'object', 'SportsTeam', array( 'props' => array( $m( 'name', 'home_team', $req ) ) ) ), $p( 'awayTeam', 'object', 'SportsTeam', array( 'props' => array( $m( 'name', 'away_team', $req ) ) ) ) ) ), array() ),
			'festival'            => array( __( 'Festival', 'publishrank' ), __( 'A Festival that runs over several days.', 'publishrank' ), 'Festival', 'events', $none, $event_props, array() ),

			/* ---------------- Education ---------------- */
			'learning-resource'   => array( __( 'Lesson or learning material', 'publishrank' ), __( 'A LearningResource with level, resource type and what it teaches.', 'publishrank' ), 'LearningResource', 'education', $none, array( $name, $desc, $url, $img, $lang, $m( 'educationalLevel', 'educational_level' ), $m( 'learningResourceType', 'resource_type' ), $m( 'teaches', 'teaches' ), $m( 'timeRequired', 'minutes_required', array( 'format' => 'duration_minutes' ) ), $auth, $org ), array() ),
			'study-program'       => array( __( 'Degree or study programme', 'publishrank' ), __( 'An EducationalOccupationalProgram: a degree, diploma or vocational programme.', 'publishrank' ), 'EducationalOccupationalProgram', 'education', $none, array( $name, $desc, $url, $m( 'educationalCredentialAwarded', 'credential_awarded' ), $m( 'timeToComplete', 'time_to_complete' ), $m( 'programPrerequisites', 'prerequisites' ), $m( 'occupationalCategory', 'occupational_category' ), $p( 'provider', 'ref', 'ref.organization' ) ), array() ),
			'quiz'                => array( __( 'Quiz', 'publishrank' ), __( 'A Quiz with its subject and level.', 'publishrank' ), 'Quiz', 'education', $none, array( $name, $desc, $url, $m( 'about', 'quiz_subject' ), $m( 'educationalLevel', 'educational_level' ), $lang ), array() ),

			/* ---------------- Health ---------------- */
			'medical-condition'   => array( __( 'Medical condition', 'publishrank' ), __( 'A MedicalCondition page: other names, symptoms and treatment summaries from custom fields.', 'publishrank' ), 'MedicalCondition', 'health', $none, array( $name, $desc, $url, $m( 'alternateName', 'alternate_name' ), $p( 'signOrSymptom', 'object', 'MedicalSymptom', array( 'props' => array( $m( 'name', 'symptoms', $req ) ) ) ), $p( 'possibleTreatment', 'object', 'MedicalTherapy', array( 'props' => array( $m( 'name', 'treatment', $req ) ) ) ) ), array() ),
			'physician'           => array( __( 'Doctor or practice', 'publishrank' ), __( 'A Physician profile with speciality, address and phone.', 'publishrank' ), 'Physician', 'health', $none, array_merge( $place_props, array( $m( 'medicalSpecialty', 'medical_specialty' ), $m( 'isAcceptingNewPatients', 'accepting_new_patients' ) ) ), array() ),
			'drug'                => array( __( 'Medicine', 'publishrank' ), __( 'A Drug page with active ingredient, dosage form and whether a prescription is needed.', 'publishrank' ), 'Drug', 'health', $none, array( $name, $desc, $url, $m( 'activeIngredient', 'active_ingredient' ), $m( 'dosageForm', 'dosage_form' ), $m( 'nonProprietaryName', 'generic_name' ), $m( 'prescriptionStatus', 'prescription_status' ) ), array() ),

			/* ---------------- Recipes & food ---------------- */
			'menu'                => array( __( 'Restaurant menu', 'publishrank' ), __( 'A Menu page connected to your business.', 'publishrank' ), 'Menu', 'food', $none, array( $name, $desc, $url, $lang, $p( 'provider', 'ref', 'ref.organization' ) ), array() ),
			'how-to'              => array( __( 'How-to guide', 'publishrank' ), __( 'A HowTo with steps (one per line in the custom field "steps"), tools, supplies and total time.', 'publishrank' ), 'HowTo', 'food', $none, array( $name, $desc, $img, $m( 'step', 'steps', array( 'required' => true, 'format' => 'lines' ) ), $m( 'tool', 'tools', array( 'format' => 'lines' ) ), $m( 'supply', 'supplies', array( 'format' => 'lines' ) ), $m( 'totalTime', 'total_minutes', array( 'format' => 'duration_minutes' ) ) ), array() ),

			/* ---------------- Video, audio & images ---------------- */
			'audio-object'        => array( __( 'Audio recording', 'publishrank' ), __( 'An AudioObject with the audio file address, length and transcript.', 'publishrank' ), 'AudioObject', 'media', $none, array( $name, $desc, $m( 'contentUrl', 'audio_url', array( 'required' => true, 'format' => 'url' ) ), $m( 'duration', 'audio_minutes', array( 'format' => 'duration_minutes' ) ), $m( 'transcript', 'transcript' ), $p( 'uploadDate', 'dynamic', 'post.date_published' ) ), array( 'main_entity' => false ) ),
			'photograph'          => array( __( 'Photograph', 'publishrank' ), __( 'A Photograph with its creator, licence and copyright notice.', 'publishrank' ), 'Photograph', 'media', $none, array( $name, $desc, $p( 'image', 'dynamic', 'post.featured_image', $req ), $p( 'creator', 'dynamic', 'post.author_person' ), $m( 'license', 'license_url', array( 'format' => 'url' ) ), $m( 'copyrightNotice', 'copyright_notice' ), $m( 'contentLocation', 'photo_location' ), $pub ), array() ),
			'movie'               => array( __( 'Film', 'publishrank' ), __( 'A Movie with director, release date and poster image.', 'publishrank' ), 'Movie', 'media', $none, array( $name, $desc, $p( 'image', 'dynamic', 'post.featured_image', $req ), $p( 'director', 'object', 'Person', array( 'props' => array( $m( 'name', 'director', $req ) ) ) ), $m( 'dateCreated', 'release_date', array( 'format' => 'date' ) ), $m( 'duration', 'runtime_minutes', array( 'format' => 'duration_minutes' ) ), $m( 'genre', 'genre' ) ), array() ),
			'tv-series'           => array( __( 'TV series', 'publishrank' ), __( 'A TVSeries with seasons, start date and production company.', 'publishrank' ), 'TVSeries', 'media', $none, array( $name, $desc, $img, $m( 'numberOfSeasons', 'seasons', array( 'format' => 'integer' ) ), $m( 'numberOfEpisodes', 'episodes', array( 'format' => 'integer' ) ), $m( 'startDate', 'first_aired', array( 'format' => 'date' ) ), $m( 'genre', 'genre' ) ), array() ),

			/* ---------------- Books & publications ---------------- */
			'book'                => array( __( 'Book', 'publishrank' ), __( 'A Book with author, ISBN, page count, publisher and publication date.', 'publishrank' ), 'Book', 'books', $none, array( $name, $desc, $img, $url, $p( 'author', 'object', 'Person', array( 'required' => true, 'props' => array( $m( 'name', 'book_author', $req ) ) ) ), $m( 'isbn', 'isbn' ), $m( 'numberOfPages', 'pages', array( 'format' => 'integer' ) ), $m( 'bookEdition', 'edition' ), $m( 'bookFormat', 'book_format', array( 'format' => 'enum' ) ), $m( 'datePublished', 'book_published', array( 'format' => 'date' ) ), $p( 'publisher', 'object', 'Organization', array( 'props' => array( $m( 'name', 'book_publisher', $req ) ) ) ), $lang ), array() ),
			'periodical'          => array( __( 'Magazine or journal', 'publishrank' ), __( 'A Periodical with its ISSN and publisher.', 'publishrank' ), 'Periodical', 'books', $none, array( $name, $desc, $url, $img, $m( 'issn', 'issn' ), $org, $lang ), array() ),
			'thesis'              => array( __( 'Thesis or dissertation', 'publishrank' ), __( 'A Thesis with the degree it was written for and the institution.', 'publishrank' ), 'Thesis', 'books', $none, array( $name, $desc, $url, $m( 'inSupportOf', 'degree' ), $p( 'author', 'dynamic', 'post.author_person' ), $pub, $p( 'sourceOrganization', 'object', 'CollegeOrUniversity', array( 'props' => array( $m( 'name', 'institution', $req ) ) ) ) ), array() ),

			/* ---------------- Software & apps ---------------- */
			'software-application' => array( __( 'Software', 'publishrank' ), __( 'A SoftwareApplication with operating system, category, version and price.', 'publishrank' ), 'SoftwareApplication', 'software', $none, $software, array() ),
			'mobile-application'  => array( __( 'Mobile app', 'publishrank' ), __( 'A MobileApplication for iOS and Android apps.', 'publishrank' ), 'MobileApplication', 'software', $none, $software, array() ),
			'web-application'     => array( __( 'Web app', 'publishrank' ), __( 'A WebApplication that runs in the browser, with the browsers it needs.', 'publishrank' ), 'WebApplication', 'software', $none, array_merge( $software, array( $m( 'browserRequirements', 'browser_requirements' ) ) ), array() ),
			'video-game'          => array( __( 'Video game', 'publishrank' ), __( 'A VideoGame with platforms, genre and publisher.', 'publishrank' ), 'VideoGame', 'software', $none, array( $name, $desc, $img, $url, $m( 'gamePlatform', 'platforms', array( 'format' => 'lines' ) ), $m( 'genre', 'genre' ), $m( 'operatingSystem', 'operating_system' ), $m( 'applicationCategory', 'application_category' ), $offer ), array() ),
			'source-code'         => array( __( 'Source code repository', 'publishrank' ), __( 'A SoftwareSourceCode with repository address, language and licence.', 'publishrank' ), 'SoftwareSourceCode', 'software', $none, array( $name, $desc, $m( 'codeRepository', 'repository_url', array( 'required' => true, 'format' => 'url' ) ), $m( 'programmingLanguage', 'programming_language' ), $m( 'license', 'license_url', array( 'format' => 'url' ) ), $m( 'runtimePlatform', 'runtime_platform' ) ), array() ),

			/* ---------------- Podcasts & music ---------------- */
			'podcast-series'      => array( __( 'Podcast show', 'publishrank' ), __( 'A PodcastSeries with its feed address.', 'publishrank' ), 'PodcastSeries', 'podcasts', $none, array( $name, $desc, $url, $img, $m( 'webFeed', 'feed_url', array( 'required' => true, 'format' => 'url' ) ), $lang, $org ), array() ),
			'podcast-episode'     => array( __( 'Podcast episode', 'publishrank' ), __( 'A PodcastEpisode with the audio file, length and the show it belongs to.', 'publishrank' ), 'PodcastEpisode', 'podcasts', $none, array( $name, $desc, $url, $pub, $m( 'duration', 'episode_minutes', array( 'format' => 'duration_minutes' ) ), $m( 'episodeNumber', 'episode_number', array( 'format' => 'integer' ) ), $p( 'associatedMedia', 'object', 'AudioObject', array( 'required' => true, 'props' => array( $m( 'contentUrl', 'audio_url', array( 'required' => true, 'format' => 'url' ) ) ) ) ), $p( 'partOfSeries', 'object', 'PodcastSeries', array( 'props' => array( $m( 'name', 'podcast_name', $req ), $m( 'url', 'podcast_url', array( 'format' => 'url' ) ) ) ) ) ), array() ),
			'music-album'         => array( __( 'Music album', 'publishrank' ), __( 'A MusicAlbum with artist, release date and number of tracks.', 'publishrank' ), 'MusicAlbum', 'podcasts', $none, array( $name, $desc, $img, $url, $p( 'byArtist', 'object', 'MusicGroup', array( 'required' => true, 'props' => array( $m( 'name', 'artist', $req ) ) ) ), $m( 'datePublished', 'release_date', array( 'format' => 'date' ) ), $m( 'numTracks', 'tracks', array( 'format' => 'integer' ) ), $m( 'genre', 'genre' ) ), array() ),
			'music-recording'     => array( __( 'Song or track', 'publishrank' ), __( 'A MusicRecording with artist, album, length and ISRC code.', 'publishrank' ), 'MusicRecording', 'podcasts', $none, array( $name, $desc, $url, $p( 'byArtist', 'object', 'MusicGroup', array( 'required' => true, 'props' => array( $m( 'name', 'artist', $req ) ) ) ), $p( 'inAlbum', 'object', 'MusicAlbum', array( 'props' => array( $m( 'name', 'album', $req ) ) ) ), $m( 'duration', 'track_minutes', array( 'format' => 'duration_minutes' ) ), $m( 'isrcCode', 'isrc' ) ), array() ),

			/* ---------------- Jobs ---------------- */
			'job-posting'         => array( __( 'Job vacancy', 'publishrank' ), __( 'A JobPosting with title, description, dates, employment type, place of work and salary.', 'publishrank' ), 'JobPosting', 'jobs', $none, array( $p( 'title', 'dynamic', 'post.title', $req ), $p( 'description', 'dynamic', 'post.content_text', array( 'required' => true, 'fallback' => '{{post.description}}' ) ), $p( 'datePosted', 'dynamic', 'post.date_published', array( 'required' => true, 'format' => 'date' ) ), $m( 'validThrough', 'valid_through' ), $m( 'employmentType', 'employment_type' ), $p( 'hiringOrganization', 'ref', 'ref.organization', $req ), $p( 'jobLocation', 'object', 'Place', array( 'props' => array( $p( 'address', 'object', 'PostalAddress', array( 'required' => true, 'props' => array( $m( 'streetAddress', 'street_address' ), $m( 'addressLocality', 'city', $req ), $m( 'addressRegion', 'region' ), $m( 'postalCode', 'postal_code' ), $m( 'addressCountry', 'country', $req ) ) ) ) ) ) ), $m( 'jobLocationType', 'job_location_type' ), $p( 'baseSalary', 'object', 'MonetaryAmount', array( 'props' => array( $m( 'currency', 'salary_currency', $req ), $p( 'value', 'object', 'QuantitativeValue', array( 'required' => true, 'props' => array( $m( 'value', 'salary', array( 'required' => true, 'format' => 'number' ) ), $m( 'unitText', 'salary_unit' ) ) ) ) ) ) ), $p( 'url', 'dynamic', 'post.canonical' ) ), array() ),
			'occupation'          => array( __( 'Occupation guide', 'publishrank' ), __( 'An Occupation page describing a profession, its skills and qualifications.', 'publishrank' ), 'Occupation', 'jobs', $none, array( $name, $desc, $url, $m( 'skills', 'skills' ), $m( 'qualifications', 'qualifications' ), $m( 'responsibilities', 'responsibilities' ), $m( 'occupationalCategory', 'occupational_category' ) ), array() ),

			/* ---------------- Places & travel ---------------- */
			'tourist-attraction'  => array( __( 'Tourist attraction', 'publishrank' ), __( 'A TouristAttraction with address, coordinates and whether entry is free.', 'publishrank' ), 'TouristAttraction', 'places', $none, array_merge( $place_props, array( $m( 'isAccessibleForFree', 'free_entry', array( 'format' => 'boolean' ) ), $m( 'touristType', 'tourist_type' ) ) ), array() ),
			'place'               => array( __( 'Place or landmark', 'publishrank' ), __( 'A Place with address and map coordinates.', 'publishrank' ), 'Place', 'places', $none, $place_props, array() ),
			'trip'                => array( __( 'Tour or trip', 'publishrank' ), __( 'A TouristTrip with its itinerary text and price.', 'publishrank' ), 'TouristTrip', 'places', $none, array( $name, $desc, $img, $url, $m( 'touristType', 'tourist_type' ), $offer, $p( 'provider', 'ref', 'ref.organization' ) ), array() ),

			/* ---------------- Reviews & fact checks ---------------- */
			'review'              => array( __( 'Review', 'publishrank' ), __( 'A Review of a product, place, book, film or service with your rating.', 'publishrank' ), 'Review', 'reviews', $none, array( $p( 'name', 'dynamic', 'post.title' ), $p( 'itemReviewed', 'object', 'Thing', array( 'required' => true, 'props' => array( $m( 'name', 'reviewed_item', $req ) ) ) ), $p( 'reviewRating', 'object', 'Rating', array( 'required' => true, 'props' => array( $m( 'ratingValue', 'rating', array( 'required' => true, 'format' => 'number' ) ), $m( 'bestRating', 'best_rating', array( 'format' => 'number' ) ), $m( 'worstRating', 'worst_rating', array( 'format' => 'number' ) ) ) ) ), $p( 'reviewBody', 'dynamic', 'post.excerpt', array( 'fallback' => '{{post.description}}' ) ), $p( 'author', 'dynamic', 'post.author_person', $req ), $pub, $org ), array() ),
			'claim-review'        => array( __( 'Fact check', 'publishrank' ), __( 'A ClaimReview: the claim you checked, who made it and your verdict.', 'publishrank' ), 'ClaimReview', 'reviews', $none, array( $m( 'claimReviewed', 'claim', $req ), $p( 'reviewRating', 'object', 'Rating', array( 'required' => true, 'props' => array( $m( 'alternateName', 'claim_verdict', $req ), $m( 'ratingValue', 'claim_rating', array( 'format' => 'number' ) ), $m( 'bestRating', 'claim_best_rating', array( 'format' => 'number' ) ), $m( 'worstRating', 'claim_worst_rating', array( 'format' => 'number' ) ) ) ) ), $p( 'itemReviewed', 'object', 'Claim', array( 'props' => array( $p( 'author', 'object', 'Organization', array( 'required' => true, 'props' => array( $m( 'name', 'claim_author', $req ) ) ) ), $m( 'datePublished', 'claim_date', array( 'format' => 'date' ) ) ) ) ), $p( 'url', 'dynamic', 'post.canonical', $req ), $p( 'author', 'ref', 'ref.organization' ), $pub ), array() ),

			/* ---------------- Other creative works ---------------- */
			'dataset'             => array( __( 'Dataset', 'publishrank' ), __( 'A Dataset with description, licence, keywords and download address.', 'publishrank' ), 'Dataset', 'creative', $none, array( $name, $p( 'description', 'dynamic', 'post.description', $req ), $url, $p( 'keywords', 'dynamic', 'post.tags' ), $m( 'license', 'license_url', array( 'format' => 'url' ) ), $p( 'creator', 'ref', 'ref.organization' ), $p( 'distribution', 'object', 'DataDownload', array( 'props' => array( $m( 'contentUrl', 'download_url', array( 'required' => true, 'format' => 'url' ) ), $m( 'encodingFormat', 'file_format' ) ) ) ), $pub, $mod ), array() ),
			'visual-artwork'      => array( __( 'Artwork', 'publishrank' ), __( 'A VisualArtwork with artist, medium, form and size.', 'publishrank' ), 'VisualArtwork', 'creative', $none, array( $name, $desc, $img, $p( 'creator', 'object', 'Person', array( 'props' => array( $m( 'name', 'artist', $req ) ) ) ), $m( 'artMedium', 'art_medium' ), $m( 'artform', 'artform' ), $m( 'artworkSurface', 'art_surface' ), $m( 'dateCreated', 'date_created', array( 'format' => 'date' ) ) ), array() ),
			'quotation'           => array( __( 'Quotation', 'publishrank' ), __( 'A Quotation with the person who said it.', 'publishrank' ), 'Quotation', 'creative', $none, array( $p( 'text', 'dynamic', 'post.excerpt', array( 'required' => true, 'fallback' => '{{post.title}}' ) ), $p( 'spokenByCharacter', 'object', 'Person', array( 'props' => array( $m( 'name', 'quoted_person', $req ) ) ) ), $url ), array() ),
			'creative-work'       => array( __( 'General creative work', 'publishrank' ), __( 'A plain CreativeWork for anything that has no more specific type: name, description, author, dates and licence.', 'publishrank' ), 'CreativeWork', 'creative', $none, array( $name, $desc, $url, $img, $auth, $org, $pub, $mod, $lang, $m( 'license', 'license_url', array( 'format' => 'url' ) ) ), array() ),
		);
		$out = array();
		foreach ( $defs as $id => $d ) {
			$out[ $id ] = array( 'name' => $d[0], 'description' => $d[1], 'type' => $d[2], 'category' => $d[3], 'conditions' => $d[4], 'properties' => $d[5], 'extra' => $d[6] );
		}
		return $out;
	}
}
