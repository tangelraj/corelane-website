
import { useState, useEffect, useRef } from "react";

import {
    Star,
    Pencil,
    Send,
    LoaderCircle,
    MessageSquare,
} from "lucide-react";

import useApi from "../hooks/useApi";

import {
    getImageUrl,
    postApi,
} from "../services/api";

import "../styles/reviews.css";


// ==========================================
// STAR VALUES
// ==========================================

const stars = [1, 2, 3, 4, 5];


// ==========================================
// VALID AVATAR COLOR
// ==========================================

function validColor(color) {

    return /^#[0-9a-fA-F]{6}$/.test(color || "")

        ? color

        : "#6841d9";

}


// ==========================================
// CUSTOMER AVATAR COMPONENT
// ==========================================

function ReviewAvatar({ review }) {

    const imageUrl = getImageUrl(
        review.avatar_image
    );

    const [imageError, setImageError] =
        useState(false);

    useEffect(() => {

        setImageError(false);

    }, [imageUrl]);


    const initial = Array.from(
        String(review.customer_name || "C").trim()
    )[0]?.toUpperCase() || "C";


    return (

        <div
            className="review-avatar"
            style={{
                backgroundColor:
                    validColor(review.avatar_color),
            }}
        >

            {imageUrl && !imageError ? (

                <img
                    src={imageUrl}
                    alt=""
                    className="review-avatar-image"
                    loading="lazy"
                    onError={() => setImageError(true)}
                />

            ) : (

                initial

            )}

        </div>

    );

}


// ==========================================
// REVIEWS COMPONENT
// ==========================================

export default function Reviews() {


    // ======================================
    // FETCH REVIEWS API
    // ======================================

    const {

        data,

        loading,

        error,

    } = useApi("reviews.php");


    const section = data?.section ?? null;


    const reviews = Array.isArray(data?.items)

        ? [...data.items].sort(
            (a, b) =>
                Number(a.display_order || 0) -
                Number(b.display_order || 0) ||
                Number(b.id) - Number(a.id)
        )

        : [];


    // ======================================
    // FORM STATES
    // ======================================

    const [customerName, setCustomerName] =
        useState("");

    const [city, setCity] =
        useState("");

    const [rating, setRating] =
        useState(0);

    const [hoverRating, setHoverRating] =
        useState(0);

    const [reviewMessage, setReviewMessage] =
        useState("");

    const [status, setStatus] =
        useState("");

    const [statusType, setStatusType] =
        useState("");

    const [submitting, setSubmitting] =
        useState(false);

    const submittingRef = useRef(false);


    // ======================================
    // API ERROR HANDLING
    // ======================================

    useEffect(() => {

        if (error) {

            console.error("Reviews API:", error);

        }

    }, [error]);


    // ======================================
    // HANDLE REVIEW SUBMISSION
    // ======================================

    const handleSubmit = async (event) => {

        event.preventDefault();

        if (submittingRef.current) {

            return;

        }

        setStatus("");

        setStatusType("");


        const name = customerName.trim();

        const customerCity = city.trim();

        const message = reviewMessage.trim();


        // VALIDATE CUSTOMER NAME

        if (name.length < 2) {

            setStatusType("error");

            setStatus(
                "Please enter a valid customer name."
            );

            return;

        }


        // VALIDATE RATING

        if (
            !Number.isInteger(rating) ||
            rating < 1 ||
            rating > 5
        ) {

            setStatusType("error");

            setStatus(
                "Please select a star rating."
            );

            return;

        }


        // VALIDATE REVIEW MESSAGE

        if (
            message.length < 5 ||
            message.length > 2000
        ) {

            setStatusType("error");

            setStatus(
                "Review must contain 5 to 2000 characters."
            );

            return;

        }


        // ==================================
        // SUBMIT TO PHP BACKEND
        // ==================================

        submittingRef.current = true;

        setSubmitting(true);


        try {

            const response = await postApi(

                "submit_review.php",

                {

                    customer_name: name,

                    city: customerCity,

                    rating: rating,

                    review_message: message,

                }

            );


            // SUCCESS MESSAGE

            setStatusType("success");

            setStatus(

                response?.message ||

                section?.success_message ||

                "Thank you! Your review has been submitted for approval."

            );


            // RESET FORM

            setCustomerName("");

            setCity("");

            setRating(0);

            setHoverRating(0);

            setReviewMessage("");

        } catch (error) {

            setStatusType("error");

            setStatus(

                error.message ||

                "Unable to submit your review. Please try again."

            );

        } finally {

            submittingRef.current = false;

            setSubmitting(false);

        }

    };


    // ======================================
    // SECTION VISIBILITY
    // ======================================

    if (loading || error || !section) {

        return null;

    }

    if (Number(section.is_active ?? 1) === 0) {

        return null;

    }


    // ======================================
    // REVIEWS SECTION DESIGN
    // ======================================

    return (

        <section
            className="reviews-section"
            id="reviews"
        >

            {/* DECORATIVE BACKGROUND */}

            <div
                className="reviews-decoration reviews-decoration-one"
                aria-hidden="true"
            />

            <div
                className="reviews-decoration reviews-decoration-two"
                aria-hidden="true"
            />

            <div
                className="reviews-decoration reviews-decoration-three"
                aria-hidden="true"
            />


            <div className="reviews-container">


                {/* SECTION HEADING */}

                <div className="reviews-heading">

                    {section.badge_text && (

                        <span className="reviews-badge">

                            {section.badge_text}

                        </span>

                    )}


                    <h2 className="reviews-title">

                        {section.title}

                        {" "}

                        {section.highlighted_title && (

                            <span>

                                {section.highlighted_title}

                            </span>

                        )}

                        {" "}

                        {section.second_title}

                    </h2>


                    {section.description && (

                        <p>

                            {section.description}

                        </p>

                    )}

                </div>


                {/* TWO COLUMN LAYOUT */}

                <div className="reviews-grid">


                    {/* LEFT SIDE CUSTOMER REVIEWS */}

                    <div className="reviews-list">


                        {/* EMPTY STATE */}

                        {reviews.length === 0 && (

                            <div className="reviews-empty-state">

                                <div className="reviews-empty-icon">

                                    <MessageSquare
                                        size={35}
                                        strokeWidth={1.5}
                                    />

                                </div>

                                <h3>

                                    Be the first to review us!

                                </h3>

                                <p>

                                    Share your experience with our
                                    products and services.

                                </p>

                            </div>

                        )}


                        {/* APPROVED CUSTOMER REVIEWS */}

                        {reviews.map((item) => {

                            const customerRating = Math.max(
                                0,
                                Math.min(
                                    5,
                                    Number(item.rating) || 0
                                )
                            );

                            return (

                                <article
                                    className="review-card"
                                    key={item.id}
                                >

                                    <div className="review-card-header">


                                        {/* CUSTOMER AVATAR */}

                                        <ReviewAvatar review={item} />


                                        {/* CUSTOMER NAME AND CITY */}

                                        <div className="review-customer">

                                            <h3>

                                                {item.customer_name}

                                            </h3>


                                            {item.city && (

                                                <p>

                                                    {item.city}

                                                </p>

                                            )}

                                        </div>


                                        {/* CUSTOMER STAR RATING */}

                                        <div
                                            className="review-stars"
                                            aria-label={
                                                `${customerRating} out of 5 stars`
                                            }
                                        >

                                            {stars.map((star) => (

                                                <Star
                                                    key={star}
                                                    size={21}
                                                    strokeWidth={1.5}
                                                    fill={
                                                        star <= customerRating
                                                            ? "currentColor"
                                                            : "none"
                                                    }
                                                    aria-hidden="true"
                                                />

                                            ))}

                                        </div>

                                    </div>


                                    {/* REVIEW DESCRIPTION */}

                                    <p className="review-message">

                                        {item.review_message}

                                    </p>

                                </article>

                            );

                        })}

                    </div>


                    {/* RIGHT SIDE REVIEW FORM */}

                    <div className="review-form-card">


                        {/* TOP RIGHT DECORATION */}

                        <div
                            className="review-form-corner"
                            aria-hidden="true"
                        />


                        {/* FORM HEADING */}

                        <div className="review-form-heading">

                            <div className="review-pencil-icon">

                                <Pencil
                                    size={25}
                                    strokeWidth={2}
                                />

                            </div>


                            <div>

                                <h3>

                                    {section.form_title}

                                </h3>

                                {section.form_description && (

                                    <p>

                                        {section.form_description}

                                    </p>

                                )}

                            </div>

                        </div>


                        {/* REVIEW FORM */}

                        <form
                            className="review-form"
                            onSubmit={handleSubmit}
                            aria-busy={submitting}
                        >


                            {/* CUSTOMER NAME */}

                            <div className="review-form-group">

                                <label htmlFor="review-customer-name">

                                    Customer Name <span>*</span>

                                </label>


                                <input
                                    id="review-customer-name"
                                    type="text"
                                    placeholder="Enter your name"
                                    value={customerName}
                                    onChange={(event) => {

                                        setCustomerName(
                                            event.target.value
                                        );

                                        setStatus("");

                                    }}
                                    minLength={2}
                                    maxLength={100}
                                    autoComplete="name"
                                    disabled={submitting}
                                    required
                                />

                            </div>


                            {/* CUSTOMER CITY */}

                            <div className="review-form-group">

                                <label htmlFor="review-customer-city">

                                    City (Optional)

                                </label>


                                <input
                                    id="review-customer-city"
                                    type="text"
                                    placeholder="Enter your city"
                                    value={city}
                                    onChange={(event) => {

                                        setCity(event.target.value);

                                        setStatus("");

                                    }}
                                    maxLength={150}
                                    autoComplete="address-level2"
                                    disabled={submitting}
                                />

                            </div>


                            {/* INTERACTIVE STAR RATING */}

                            <fieldset
                                className="review-rating-field"
                                disabled={submitting}
                            >

                                <legend>

                                    Rating <span>*</span>

                                </legend>


                                <div
                                    className="review-rating-buttons"
                                    onMouseLeave={() => setHoverRating(0)}
                                >

                                    {stars.map((star) => (

                                        <button
                                            key={star}
                                            type="button"
                                            className={
                                                `review-rating-star ${
                                                    star <= (hoverRating || rating)
                                                        ? "active"
                                                        : ""
                                                }`
                                            }
                                            onMouseEnter={() =>
                                                setHoverRating(star)
                                            }
                                            onClick={() => {

                                                setRating(star);

                                                setStatus("");

                                            }}
                                            aria-label={
                                                `Rate ${star} out of 5 stars`
                                            }
                                            aria-pressed={rating === star}
                                        >

                                            <Star
                                                size={30}
                                                strokeWidth={1.8}
                                                aria-hidden="true"
                                            />

                                        </button>

                                    ))}

                                </div>

                            </fieldset>


                            {/* CUSTOMER REVIEW */}

                            <div className="review-form-group">

                                <label htmlFor="review-message">

                                    Your Review <span>*</span>

                                </label>


                                <textarea
                                    id="review-message"
                                    placeholder="Write your review here..."
                                    value={reviewMessage}
                                    onChange={(event) => {

                                        setReviewMessage(
                                            event.target.value
                                        );

                                        setStatus("");

                                    }}
                                    rows={5}
                                    minLength={5}
                                    maxLength={2000}
                                    disabled={submitting}
                                    required
                                />


                                <small className="review-character-count">

                                    {reviewMessage.length}/2000

                                </small>

                            </div>


                            {/* STATUS MESSAGE */}

                            {status && (

                                <div
                                    className={
                                        `review-status ${statusType}`
                                    }
                                    role={
                                        statusType === "error"
                                            ? "alert"
                                            : "status"
                                    }
                                >

                                    {status}

                                </div>

                            )}


                            {/* APPROVAL INFORMATION */}

                            <p className="review-approval-note">

                                Your name, city, rating and review
                                may be displayed publicly after approval.

                            </p>


                            {/* SUBMIT REVIEW BUTTON */}

                            <button
                                type="submit"
                                className="review-submit-button"
                                disabled={submitting}
                            >

                                {submitting ? (

                                    <>

                                        <LoaderCircle
                                            size={19}
                                            className="review-spinner"
                                        />

                                        Submitting Review...

                                    </>

                                ) : (

                                    <>

                                        <Send
                                            size={19}
                                            strokeWidth={2}
                                        />

                                        {section.button_text ||
                                            "Submit Review"}

                                    </>

                                )}

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </section>

    );

}
