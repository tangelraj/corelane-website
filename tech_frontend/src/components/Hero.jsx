
import { useEffect, useState } from "react";

import {
    ArrowRight,
    ShieldCheck,
    Shield,
    BadgeCheck,
    CheckCircle,
    Award,
    Clock,
} from "lucide-react";

import useApi from "../hooks/useApi";

import { getImageUrl } from "../services/api";

import "../styles/hero.css";


// ==========================================
// DEFAULT HERO CONTENT
// ==========================================

const defaultHeroData = {

    badgeText: "COMPUTER SALES & SERVICE",

    title: "One supplier for",

    highlightedTitle: "every piece",

    description:
        "We supply the products and accessories needed for a complete computer setup — from the screen you look at to the cable that connects you.",

    primaryButtonText: "Explore Products",

    primaryButtonLink: "#products",

    secondaryButtonText: "Request a Quote",

    secondaryButtonLink: "#contact",

    warrantyTitle: "1-Year Service Warranty",

    warrantyDescription: "(Warranty Protection Included)",

    warrantyIcon: "ShieldCheck",

    backgroundImage: "/images/hero-computer.png",

};


// ==========================================
// WARRANTY ICONS
// ==========================================

const warrantyIcons = {

    ShieldCheck,

    Shield,

    BadgeCheck,

    CheckCircle,

    Award,

    Clock,

};


// ==========================================
// HERO COMPONENT
// ==========================================

export default function Hero() {

    const {
        data,
        loading,
        error,
    } = useApi("hero.php");


    // ======================================
    // NORMALIZE API RESPONSE
    // ======================================

    const hero = Array.isArray(data)

        ? data[0] || {}

        : data?.section ||
          data?.hero ||
          data || {};


    // ======================================
    // DYNAMIC HERO CONTENT
    // ======================================

    const heroData = {

        badgeText:
            hero.badge_text ??
            defaultHeroData.badgeText,

        title:
            hero.title ??
            defaultHeroData.title,

        highlightedTitle:
            hero.highlighted_title ??
            defaultHeroData.highlightedTitle,

        description:
            hero.description ??
            defaultHeroData.description,

        primaryButtonText:
            hero.primary_button_text ??
            defaultHeroData.primaryButtonText,

        primaryButtonLink:
            hero.primary_button_link ??
            defaultHeroData.primaryButtonLink,

        secondaryButtonText:
            hero.secondary_button_text ??
            defaultHeroData.secondaryButtonText,

        secondaryButtonLink:
            hero.secondary_button_link ??
            defaultHeroData.secondaryButtonLink,

        warrantyTitle:
            hero.warranty_title ??
            defaultHeroData.warrantyTitle,

        warrantyDescription:
            hero.warranty_description ??
            defaultHeroData.warrantyDescription,

        warrantyIcon:
            hero.warranty_icon ??
            defaultHeroData.warrantyIcon,

        backgroundImage: getImageUrl(
            hero.background_image,
            defaultHeroData.backgroundImage
        ),

    };


    // ======================================
    // BACKGROUND IMAGE HANDLING
    // ======================================

    const [backgroundImage, setBackgroundImage] =
        useState(defaultHeroData.backgroundImage);


    useEffect(() => {

        let active = true;

        const image = new Image();

        image.onload = () => {

            if (active) {

                setBackgroundImage(
                    heroData.backgroundImage
                );

            }

        };

        image.onerror = () => {

            if (active) {

                setBackgroundImage(
                    defaultHeroData.backgroundImage
                );

            }

        };

        image.src = heroData.backgroundImage;


        return () => {

            active = false;

        };

    }, [heroData.backgroundImage]);


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error(
                "Hero Section API:",
                error
            );

        }

    }, [error]);


    // ======================================
    // DYNAMIC WARRANTY ICON
    // ======================================

    const WarrantyIcon =
        Object.prototype.hasOwnProperty.call(
            warrantyIcons,
            heroData.warrantyIcon
        )
            ? warrantyIcons[heroData.warrantyIcon]
            : ShieldCheck;


    // ======================================
    // PRESERVE ORIGINAL HEADING LAYOUT
    // ======================================

    const title = String(
        heroData.title || ""
    ).trim();

    const endsWithFor = /\s+for$/i.test(title);

    const firstTitle = endsWithFor

        ? title.replace(/\s+for$/i, "")

        : title;

    const secondTitle = endsWithFor

        ? title.match(/for$/i)[0]

        : "";


    // ======================================
    // SECTION VISIBILITY
    // ======================================

    if (
        !loading &&
        !error &&
        (
            data === null ||
            (Array.isArray(data) && data.length === 0) ||
            (
                data &&
                Object.prototype.hasOwnProperty.call(
                    data,
                    "section"
                ) &&
                data.section === null
            ) ||
            Number(hero.is_active ?? 1) === 0
        )
    ) {

        return null;

    }


    // ======================================
    // HERO DESIGN
    // ======================================

    return (

        <section
            className="hero-section"
            id="home"
            style={{
                backgroundImage: `
                    linear-gradient(
                        90deg,
                        rgba(255, 252, 244, 0.97) 0%,
                        rgba(255, 252, 244, 0.85) 20%,
                        rgba(255, 252, 244, 0.35) 38%,
                        rgba(255, 252, 244, 0) 58%
                    ),
                    url("${backgroundImage}")
                `,
            }}
        >

            {/* Decorative Shapes */}

            <div className="hero-shape-top"></div>

            <div className="hero-shape-bottom-left"></div>

            <div className="hero-shape-bottom-right"></div>

            <div className="hero-gold-line"></div>


            <div className="container hero-container">

                <div className="hero-content">


                    {/* Badge */}

                    {heroData.badgeText && (

                        <div className="hero-badge">

                            {heroData.badgeText}

                        </div>

                    )}


                    {/* Heading */}

                    <h1 className="hero-title">

                        {firstTitle}

                        {heroData.highlightedTitle && (

                            <>

                                <br />

                                {secondTitle && (
                                    <>{secondTitle}{" "}</>
                                )}

                                <span>

                                    {heroData.highlightedTitle}

                                </span>

                            </>

                        )}

                        {!heroData.highlightedTitle &&
                         secondTitle && (
                            <>{" "}{secondTitle}</>
                        )}

                    </h1>


                    {/* Description */}

                    {heroData.description && (

                        <>

                            <div className="hero-description-line"></div>

                            <p className="hero-description">

                                {heroData.description}

                            </p>

                        </>

                    )}


                    {/* Buttons */}

                    <div className="hero-buttons">

                        {heroData.primaryButtonText &&
                         heroData.primaryButtonLink && (

                            <a
                                href={heroData.primaryButtonLink}
                                className="hero-primary-btn"
                            >

                                {heroData.primaryButtonText}

                                <ArrowRight size={19} />

                            </a>

                        )}


                        {heroData.secondaryButtonText &&
                         heroData.secondaryButtonLink && (

                            <a
                                href={heroData.secondaryButtonLink}
                                className="hero-secondary-btn"
                            >

                                {heroData.secondaryButtonText}

                                <ArrowRight size={19} />

                            </a>

                        )}

                    </div>


                    {/* Warranty */}

                    {(heroData.warrantyTitle ||
                      heroData.warrantyDescription) && (

                        <div className="hero-warranty">

                            <div className="warranty-icon">

                                <WarrantyIcon
                                    size={38}
                                    strokeWidth={1.5}
                                />

                            </div>


                            <div className="warranty-content">

                                {heroData.warrantyTitle && (

                                    <h3>

                                        {heroData.warrantyTitle}

                                    </h3>

                                )}


                                {heroData.warrantyDescription && (

                                    <p>

                                        {heroData.warrantyDescription}

                                    </p>

                                )}

                            </div>

                        </div>

                    )}

                </div>

            </div>

        </section>

    );

}
