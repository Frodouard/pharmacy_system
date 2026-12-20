document.addEventListener(
    "DOMContentLoaded",
    function () {

        const container =
            document.getElementById(
                "medicine-items"
            );

        const addButton =
            document.getElementById(
                "add-medicine"
            );

        const totalElement =
            document.getElementById(
                "grand-total"
            );

        if (!container || !addButton) {
            return;
        }

        function calculateTotal() {

            let total = 0;

            const rows =
                container.querySelectorAll(
                    ".sale-row"
                );

            rows.forEach(
                function (row) {

                    const select =
                        row.querySelector(
                            ".medicine-select"
                        );

                    const quantity =
                        row.querySelector(
                            ".quantity"
                        );

                    const subtotal =
                        row.querySelector(
                            ".subtotal"
                        );

                    if (
                        select &&
                        quantity &&
                        subtotal
                    ) {

                        const option =
                            select.options[
                                select.selectedIndex
                            ];

                        const price =
                            parseFloat(
                                option.dataset.price
                                || 0
                            );

                        const qty =
                            parseInt(
                                quantity.value
                                || 0
                            );

                        const rowTotal =
                            price * qty;

                        subtotal.textContent =
                            rowTotal.toLocaleString()
                            + " RWF";

                        total += rowTotal;
                    }

                }
            );

            totalElement.textContent =
                total.toLocaleString()
                + " RWF";
        }


        function addEvents(row) {

            const select =
                row.querySelector(
                    ".medicine-select"
                );

            const quantity =
                row.querySelector(
                    ".quantity"
                );

            const remove =
                row.querySelector(
                    ".remove-row"
                );

            select.addEventListener(
                "change",
                calculateTotal
            );

            quantity.addEventListener(
                "input",
                calculateTotal
            );

            remove.addEventListener(
                "click",
                function () {

                    const rows =
                        container.querySelectorAll(
                            ".sale-row"
                        );

                    if (rows.length > 1) {

                        row.remove();

                        calculateTotal();

                    } else {

                        alert(
                            "At least one medicine is required."
                        );
                    }

                }
            );
        }


        const firstRow =
            container.querySelector(
                ".sale-row"
            );

        addEvents(firstRow);


        addButton.addEventListener(
            "click",
            function () {

                const first =
                    container.querySelector(
                        ".sale-row"
                    );

                const newRow =
                    first.cloneNode(true);

                newRow
                    .querySelector(
                        ".medicine-select"
                    )
                    .value = "";

                newRow
                    .querySelector(
                        ".quantity"
                    )
                    .value = 1;

                newRow
                    .querySelector(
                        ".subtotal"
                    )
                    .textContent =
                    "0 RWF";

                container.appendChild(
                    newRow
                );

                addEvents(newRow);

                calculateTotal();
            }
        );

        calculateTotal();

    }
);