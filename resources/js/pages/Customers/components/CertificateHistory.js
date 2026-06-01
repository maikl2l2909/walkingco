import React from 'react';
import PropTypes from 'prop-types';
import {Banner, DataTable} from "@shopify/polaris";
import moment from "moment";

const CertificateHistory = ({history}) => {
  const getRows = () => {
    let rowItems = [];
    history.forEach(item => {
      const {id, status_from, status_to, note, created_at} = item;
      const createdAt = moment(created_at).format('MM/DD/YY');

      rowItems.push([
        id,
        status_from,
        status_to,
        note,
        createdAt
      ]);
    });
    return rowItems;
  };

  /**
   *
   * @type {*[]}
   */
  const rows = getRows();

  return (
    <React.Fragment>{rows.length > 0 ? (<DataTable
          columnContentTypes={['text', 'text', 'text', 'text', 'text']}
          headings={[
            'Id',
            'From',
            'To',
            'Note',
            'Created At',
          ]}
          rows={rows}
        />)
        : (<div className="empty-history">
          <Banner title="Certificate's changes history is empty" status="info"/>
        </div>)
    }</React.Fragment>
  );
};

CertificateHistory.defaultProps = {
  history: [],
};

CertificateHistory.propTypes = {
  history: PropTypes.array.isRequired,
};

export default CertificateHistory;