
import {
    useState,
    useEffect,
    useCallback
} from "react";

import { getApi } from "../services/api";


export default function useApi(endpoint) {

    const [data, setData] = useState(null);

    const [loading, setLoading] = useState(true);

    const [error, setError] = useState(null);

    const [refreshCount, setRefreshCount] =
        useState(0);


    const refetch = useCallback(() => {

        setRefreshCount(previous => previous + 1);

    }, []);


    useEffect(() => {

        const controller = new AbortController();

        let active = true;


        async function fetchData() {

            setLoading(true);

            setError(null);

            try {

                const result = await getApi(
                    endpoint,
                    {
                        signal: controller.signal
                    }
                );

                if (active) {

                    setData(result);

                }

            } catch (err) {

                if (
                    active &&
                    err.name !== "AbortError"
                ) {

                    setError(
                        err.message ||
                        "Unable to load website content."
                    );

                }

            } finally {

                if (active) {

                    setLoading(false);

                }

            }

        }


        fetchData();


        return () => {

            active = false;

            controller.abort();

        };

    }, [endpoint, refreshCount]);


    return {

        data,

        loading,

        error,

        refetch

    };

}
